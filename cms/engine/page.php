<?php
// Data-driven page model. A page's content is stored as data in page.json:
//   { layout, title, meta:{...}, blocks:[ {block, data}, ... ] }
// The engine renders layout + blocks from that data on every request, reading the
// templates fresh, so editing a block template propagates to every page using it.
// index.html is a derived, always-fresh cache artifact (best-effort) so static
// hosting keeps working. These helpers assume the path/slug helpers from app.php
// (bcms_valid_slug, bcms_page_file, bcms_valid_path) are loaded.

// Cap on nested-block render/save recursion (guards against cyclic page data).
const BCMS_MAX_DEPTH = 10;

// Per-page component-style dedup. A component's scoped <style> is emitted once
// per page render (guarded by bcms_style_once), no matter how many instances
// include it. Reset at the start of each page render (bcms_render_doc). Each web
// request starts with an empty registry, so isolated single-block renders
// (GET /api/block) still emit their component styles.
function bcms_style_once(string $ref): bool
{
    // Never emit or consume the once-token while rendering the inert loop-item
    // skeleton (<template data-loop-item>) — its output is never applied, so
    // emitting there would both hide the style and suppress the ref's later real uses.
    if (!empty($GLOBALS['__bcms_skeleton'])) return false;
    if (!isset($GLOBALS['__bcms_styles_seen']) || !is_array($GLOBALS['__bcms_styles_seen'])) {
        $GLOBALS['__bcms_styles_seen'] = [];
    }
    if (isset($GLOBALS['__bcms_styles_seen'][$ref])) return false;
    $GLOBALS['__bcms_styles_seen'][$ref] = true;
    return true;
}

function bcms_style_reset(): void
{
    $GLOBALS['__bcms_styles_seen'] = [];
    $GLOBALS['__bcms_skeleton'] = false;
}

// Render one nested block ({block,data}) using the active render context. Returns
// '' for an invalid ref, a missing template, or beyond BCMS_MAX_DEPTH (the
// Renderer enforces depth; an unknown ctx also yields '').
function bcms_render_child($child): string
{
    if (!is_array($child)) return '';
    $name = (string)($child['block'] ?? '');
    if (!bcms_valid_block_ref($name)) return '';
    $ctx = $GLOBALS['__bcms_ctx'] ?? null;
    if (!$ctx) return '';
    $file = bcms_block_file($ctx['base'], $name);
    if (!is_file($file)) return '';
    $data = (isset($child['data']) && is_array($child['data'])) ? $child['data'] : [];
    return $ctx['renderer']->render($file, $data);
}

// pages/<path>/page.json (root: pages/page.json) — the canonical content store.
function bcms_page_doc_file(string $base, string $path): string
{
    return $path === ''
        ? $base . '/pages/page.json'
        : $base . '/pages/' . $path . '/page.json';
}

// A path is a page when it has a page.json (data) or a legacy index.html.
function bcms_is_page(string $base, string $slug): bool
{
    return is_file(bcms_page_doc_file($base, $slug)) || is_file(bcms_page_file($base, $slug));
}

// Block and layout templates are Blade-flavoured, so they live as *.blade.php
// (the extension editors syntax-highlight). The extension lives only here.
function bcms_block_file(string $base, string $name): string
{
    return $base . '/blocks/' . $name . '.blade.php';
}

function bcms_layout_file(string $base, string $name): string
{
    return $base . '/layouts/' . $name . '.blade.php';
}

// Author-time components live at components/<ref>.blade.php (ref may be nested,
// e.g. atoms/button). They are included by blocks via @component, never in the
// picker and never editor-droppable.
function bcms_component_file(string $base, string $ref): string
{
    return $base . '/components/' . $ref . '.blade.php';
}

// Split $s on top-level occurrences of $sep, ignoring separators inside (), [],
// {} or quotes. $limit>0 caps the number of pieces (like explode's limit).
function bcms_split_top_level(string $s, string $sep, int $limit = 0): array
{
    $out = []; $buf = ''; $depth = 0; $q = ''; $n = strlen($s); $sl = strlen($sep);
    for ($i = 0; $i < $n; $i++) {
        $ch = $s[$i];
        if ($q !== '') { $buf .= $ch; if ($ch === $q && ($i === 0 || $s[$i - 1] !== '\\')) $q = ''; continue; }
        if ($ch === '"' || $ch === "'") { $q = $ch; $buf .= $ch; continue; }
        if (strpos('([{', $ch) !== false) { $depth++; $buf .= $ch; continue; }
        if (strpos(')]}', $ch) !== false) { $depth--; $buf .= $ch; continue; }
        if ($depth === 0 && ($limit === 0 || count($out) < $limit - 1) && substr($s, $i, $sl) === $sep) {
            $out[] = $buf; $buf = ''; $i += $sl - 1; continue;
        }
        $buf .= $ch;
    }
    $out[] = $buf;
    return $out;
}

// Parse a component props array literal ['k' => expr, ...] into [k => 'expr'],
// where expr is the caller's raw PHP expression (a $var, $arr['k'], literal, …).
function bcms_parse_props(string $literal): array
{
    $literal = trim($literal);
    if ($literal === '' || $literal[0] !== '[' || substr($literal, -1) !== ']') return [];
    $inner = substr($literal, 1, -1);
    $props = [];
    foreach (bcms_split_top_level($inner, ',') as $entry) {
        $entry = trim($entry);
        if ($entry === '') continue;
        $kv = bcms_split_top_level($entry, '=>', 2);
        if (count($kv) !== 2) continue;
        if (preg_match('/^[\'"](\w+)[\'"]$/', trim($kv[0]), $km)) {
            $props[$km[1]] = trim($kv[1]);
        }
    }
    return $props;
}

// Matches one @component('ref'[, [props]]) include: group 1 is the ref, group 2
// the optional props array literal (bracket-balanced via the (?2) recursion).
// Shared by every walker below so they all agree on what an include looks like.
const BCMS_COMPONENT_RE = '/@component\s*\(\s*[\'"]([^\'"]+)[\'"]\s*(?:,\s*(\[(?:[^\[\]]++|(?2))*\]))?\s*\)/s';

// {{-- --}} doc comments are not markup: they must be stripped before scanning a
// template for directives, or example usage written in a comment (e.g. "include
// it with @component('x', [...])") is mistaken for a real directive. Mirrors the
// comment strip Compiler::compileString and bcms_lint_block_source already do.
function bcms_strip_comments(string $src): string
{
    return (string)preg_replace('/\{\{--.*?--\}\}/s', '', $src);
}

// Load a component's source as [markup, styles]: doc comments dropped, top-level
// <style> blocks lifted out so callers can place them (the compiler guards them
// behind a once-token, lint discards them — they carry no fields or props).
function bcms_component_body(string $file): array
{
    $body   = bcms_strip_comments((string)file_get_contents($file));
    $styles = [];
    $markup = (string)preg_replace_callback(
        '/<style\b[^>]*>.*?<\/style>/is',
        static function ($sm) use (&$styles) { $styles[] = $sm[0]; return ''; },
        $body
    );
    return [$markup, $styles];
}

// The prop names a component's markup requires: every $var it reads, minus the
// ones its own @foreach binds locally. A caller must supply all of them —
// components have no @defaults, so an omitted prop leaves the component's bare
// $var spliced into the caller, where it compiles into a phantom editable field
// on the *block* that is undefined at render. bcms_lint_component_props warns.
function bcms_component_required_props(string $markup): array
{
    $bound = [];
    if (preg_match_all('/@foreach\s*\(\s*.+?\s+as\s+\$(\w+)\s*\)/s', $markup, $bm)) {
        $bound = $bm[1];
    }
    $vars = [];
    if (preg_match_all('/\$(\w+)\b/', $markup, $vm)) {
        $vars = $vm[1];
    }
    return array_values(array_diff(array_unique($vars), $bound));
}

// Expand @component('ref', [props]) includes: resolve the component file,
// substitute each $prop token with the caller's expression, splice the markup
// inline, and hand each extracted <style> to $onStyle. Recurses into nested
// components; caps at BCMS_MAX_DEPTH so a cyclic include can't loop forever.
function bcms_expand_components(string $base, string $src, callable $onStyle, int $depth = 0): string
{
    if ($depth > BCMS_MAX_DEPTH) return '';
    return (string)preg_replace_callback(
        BCMS_COMPONENT_RE,
        static function ($m) use ($base, $onStyle, $depth) {
            $ref = $m[1];
            if (!bcms_valid_component_ref($ref)) return '';
            $file = bcms_component_file($base, $ref);
            if (!is_file($file)) return '';
            [$markup, $styles] = bcms_component_body($file);

            // Substitute props: replace each $key token with its caller expression
            // in a single pass (longest key first so $ab isn't shadowed by $a).
            $props = bcms_parse_props($m[2] ?? '');
            if ($props) {
                $keys = array_keys($props);
                usort($keys, static fn($a, $b) => strlen($b) <=> strlen($a));
                $alt  = implode('|', array_map(static fn($k) => preg_quote($k, '/'), $keys));
                $markup = (string)preg_replace_callback(
                    '/\$(' . $alt . ')\b/',
                    static fn($vm) => $props[$vm[1]],
                    $markup
                );
            }

            // Recurse into nested @component includes, then prepend styles.
            $markup = bcms_expand_components($base, $markup, $onStyle, $depth + 1);
            $out = '';
            foreach ($styles as $style) $out .= $onStyle($ref, $style);
            return $out . $markup;
        },
        $src
    );
}

// Available block refs, sorted: flat blocks and one level of group subfolders.
function bcms_block_names(string $base): array
{
    $names = [];
    foreach (glob($base . '/blocks/*.blade.php') ?: [] as $f) {
        $names[] = basename($f, '.blade.php');
    }
    foreach (glob($base . '/blocks/*', GLOB_ONLYDIR) ?: [] as $dir) {
        $group = basename($dir);
        foreach (glob($dir . '/*.blade.php') ?: [] as $f) {
            $names[] = $group . '/' . basename($f, '.blade.php');
        }
    }
    sort($names);
    return $names;
}

// Role/label metadata for a block ref. Flat blocks are top-level content; adding
// @inline also makes them nestable. Group (subfolder) blocks are inline-only.
function bcms_block_meta(string $base, string $ref): array
{
    $group   = strpos($ref, '/') !== false ? explode('/', $ref, 2)[0] : null;
    $last    = $group !== null ? substr($ref, strlen($group) + 1) : $ref;
    $label   = ucwords(str_replace('-', ' ', $last));
    $content = $group === null;
    $inline  = $group !== null;
    if ($group === null) {
        $src = @file_get_contents(bcms_block_file($base, $ref)) ?: '';
        if (preg_match('/@inline\b/', $src)) $inline = true;
    }
    return ['name' => $ref, 'label' => $label, 'inline' => $inline, 'content' => $content, 'group' => $group];
}

function bcms_load_doc(string $base, string $slug): ?array
{
    $f = bcms_page_doc_file($base, $slug);
    if (!is_file($f)) return null;
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

function bcms_save_doc(string $base, string $slug, array $doc): bool
{
    $f   = bcms_page_doc_file($base, $slug);
    $dir = dirname($f);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) return false;
    $json = json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;
    // Per-process temp name so two concurrent saves of the same page never write
    // the same file (a double-clicked Save would otherwise corrupt page.json).
    $tmp = $f . '.' . getmypid() . '.tmp';
    if (file_put_contents($tmp, $json) === false) {
        @unlink($tmp);
        return false;
    }
    // Keep the last good version next to the data so a bad save (empty payload,
    // editor glitch, accidental wipe) is recoverable: page.json.bak is the prior
    // content. Best-effort — never block the save on the backup.
    if (is_file($f)) {
        @copy($f, $f . '.bak');
    }
    return rename($tmp, $f);
}

// True when every element looks like a nested block ({block:...}); distinguishes
// a slot's child-list from a loop's array of field bags.
function bcms_is_block_list(array $v): bool
{
    if ($v === []) return false;
    foreach ($v as $el) {
        if (!is_array($el) || !array_key_exists('block', $el)) return false;
    }
    return true;
}

// Validate + clean a (possibly nested) block list: drop blocks with an invalid
// ref or missing template; recurse into slot child-lists; cap at BCMS_MAX_DEPTH.
function bcms_sanitize_blocks(string $base, array $blocks, int $depth = 0): array
{
    if ($depth > BCMS_MAX_DEPTH) return [];
    $out = [];
    foreach ($blocks as $b) {
        if (!is_array($b)) continue;
        $name = (string)($b['block'] ?? '');
        if (!bcms_valid_block_ref($name) || !is_file(bcms_block_file($base, $name))) continue;
        $data = (isset($b['data']) && is_array($b['data'])) ? bcms_sanitize_block_data($base, $b['data'], $depth) : [];
        $out[] = ['block' => $name, 'data' => $data];
    }
    return $out;
}

// Walk a block's data bag: recurse into slot child-lists, pass everything else
// (scalars, rich HTML, loop arrays) through unchanged.
function bcms_sanitize_block_data(string $base, array $data, int $depth): array
{
    $out = [];
    foreach ($data as $k => $v) {
        $out[$k] = (is_array($v) && bcms_is_block_list($v))
            ? bcms_sanitize_blocks($base, $v, $depth + 1)
            : $v;
    }
    return $out;
}

// Absolute paths of all components a block template transitively includes, so a
// component edit can invalidate every page that (transitively) uses it — mirroring
// how a block edit already re-renders its pages.
function bcms_block_component_refs(string $base, string $blockFile, array &$seen = []): array
{
    if (!is_file($blockFile)) return array_keys($seen);
    // Strip doc comments first, exactly as bcms_expand_components does — a real
    // render never sees an example @component written in a comment, so neither
    // may the dependency walk, or an unrelated component's edit would invalidate
    // this block and every page using it.
    $src = bcms_strip_comments((string)file_get_contents($blockFile));
    if (preg_match_all(BCMS_COMPONENT_RE, $src, $m)) {
        foreach ($m[1] as $ref) {
            if (!bcms_valid_component_ref($ref)) continue;
            $file = bcms_component_file($base, $ref);
            if (isset($seen[$file])) continue;
            $seen[$file] = true;
            bcms_block_component_refs($base, $file, $seen);
        }
    }
    return array_keys($seen);
}

// Every block ref used by a doc's blocks, including nested slot children.
function bcms_doc_block_refs(array $blocks): array
{
    $refs = [];
    foreach ($blocks as $b) {
        if (!is_array($b)) continue;
        $name = (string)($b['block'] ?? '');
        if ($name !== '') $refs[] = $name;
        foreach ((isset($b['data']) && is_array($b['data']) ? $b['data'] : []) as $v) {
            if (is_array($v) && bcms_is_block_list($v)) {
                foreach (bcms_doc_block_refs($v) as $r) $refs[] = $r;
            }
        }
    }
    return $refs;
}

// Render a page document to clean HTML (no editor scaffolding).
function bcms_render_doc(Renderer $renderer, string $base, array $doc): string
{
    bcms_style_reset();   // per-page component-style dedup starts fresh each render
    $parts = [];
    foreach (($doc['blocks'] ?? []) as $b) {
        $name = is_array($b) ? ($b['block'] ?? '') : '';
        // Accept any valid block ref (flat or group/name) — the same set the
        // save-path sanitizer keeps — so a stored block never silently fails to
        // render here.
        if (!bcms_valid_block_ref((string)$name)) continue;
        $file = bcms_block_file($base, $name);
        if (!is_file($file)) continue;
        $data = (is_array($b) && isset($b['data']) && is_array($b['data'])) ? $b['data'] : [];
        $parts[] = $renderer->render($file, $data);
    }
    $content = implode("\n", $parts);

    $layout = (string)($doc['layout'] ?? 'default');
    if (!bcms_valid_slug($layout)) $layout = 'default';
    $layoutFile = bcms_layout_file($base, $layout);
    if (!is_file($layoutFile)) $layoutFile = bcms_layout_file($base, 'default');

    $html = $renderer->render($layoutFile, [
        'title'   => (string)($doc['title'] ?? 'Untitled'),
        'content' => $content,
    ]);
    $html = bcms_inject_meta($html, is_array($doc['meta'] ?? null) ? $doc['meta'] : []);
    if (stripos($html, '<!doctype') !== 0) {
        $html = "<!doctype html>\n" . $html;
    }
    return $html;
}

// Inject SEO/meta tags into <head>. Title stays a layout concern (via $title).
function bcms_inject_meta(string $html, array $meta): string
{
    $tags = '';
    foreach ($meta as $k => $v) {
        $k = (string)$k;
        $v = is_scalar($v) ? (string)$v : '';
        if ($v === '' || $k === 'title') continue;
        if ($k === 'canonical') {
            $tags .= '<link rel="canonical" href="' . e($v) . '">';
        } elseif (strncmp($k, 'og:', 3) === 0) {
            $tags .= '<meta property="' . e($k) . '" content="' . e($v) . '">';
        } else {
            $tags .= '<meta name="' . e($k) . '" content="' . e($v) . '">';
        }
    }
    if ($tags === '') return $html;
    if (stripos($html, '</head>') !== false) {
        return preg_replace('/<\/head>/i', $tags . '</head>', $html, 1);
    }
    return $tags . $html;
}

// The cached index.html is stale when missing or older than the page data, its
// layout, or any block template it uses (so a template edit re-renders the page).
function bcms_doc_html_stale(string $base, string $slug, array $doc): bool
{
    $htmlFile = bcms_page_file($base, $slug);
    if (!is_file($htmlFile)) return true;
    $h = filemtime($htmlFile);

    $docFile = bcms_page_doc_file($base, $slug);
    if (is_file($docFile) && filemtime($docFile) > $h) return true;

    $layout = (string)($doc['layout'] ?? 'default');
    if (!bcms_valid_slug($layout)) $layout = 'default';
    $layoutFile = bcms_layout_file($base, $layout);
    if (is_file($layoutFile) && filemtime($layoutFile) > $h) return true;

    // Collect the component deps of the layout and every block into one shared
    // $seen set, then stat each component once. The layout is walked too: the
    // Compiler expands @component in a layout just as in a block, so a layout's
    // components must invalidate this page's cached html the same way.
    $seen = [];
    bcms_block_component_refs($base, $layoutFile, $seen);

    foreach (array_unique(bcms_doc_block_refs($doc['blocks'] ?? [])) as $name) {
        if (!bcms_valid_block_ref($name)) continue;
        $f = bcms_block_file($base, $name);
        if (is_file($f) && filemtime($f) > $h) return true;
        bcms_block_component_refs($base, $f, $seen);
    }
    foreach (array_keys($seen) as $cf) {
        if (is_file($cf) && filemtime($cf) > $h) return true;
    }
    return false;
}

// Best-effort write of the derived cache. Correctness never depends on this
// succeeding (the response is served from a fresh in-memory render either way).
function bcms_write_cache(string $base, string $slug, string $cleanHtml): void
{
    $f   = bcms_page_file($base, $slug);
    $dir = dirname($f);
    if (!is_dir($dir)) return;
    $tmp = $f . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, $cleanHtml) !== false) {
        @rename($tmp, $f);
    } else {
        @unlink($tmp);
    }
}

// ---- inverse: rendered HTML -> data (used by migration) --------------------

// Field name from a template expression — mirrors Compiler::fieldName.
function bcms_field_name(string $expr): string
{
    if (preg_match_all('/\[[\'"](\w+)[\'"]\]/', $expr, $m) && $m[1]) return end($m[1]);
    if (preg_match_all('/\$(\w+)/', $expr, $m) && $m[1]) return end($m[1]);
    return 'field';
}

// Map a block's link url-key -> text-key by scanning its @link directives. Lets
// migration recover link text keys from legacy HTML (rendered before the compiler
// emitted data-text-field).
function bcms_block_link_text_keys(string $blockFile): array
{
    $map = [];
    if (!is_file($blockFile)) return $map;
    $src = (string)file_get_contents($blockFile);
    if (preg_match_all('/@link\s*\(\s*(.+?)\s*,\s*(.+?)\s*\)/s', $src, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $m) {
            $map[bcms_field_name(trim($m[2]))] = bcms_field_name(trim($m[1]));
        }
    }
    return $map;
}

// innerHTML of a DOM node.
function bcms_inner_html(DOMNode $el): string
{
    $html = '';
    foreach ($el->childNodes as $c) {
        $html .= $el->ownerDocument->saveHTML($c);
    }
    return $html;
}

// Recursively extract a block's (or loop item's) field values from rendered DOM.
// Loops -> arrays of item objects; fields are leaves keyed by data-field. Legacy
// fallbacks: an image alt with no data-alt-field is stored as <key>_alt; a link
// text with no data-text-field is stored as <urlkey>__text for later schema fixup.
function bcms_dom_extract(DOMElement $scope): array
{
    $out = [];
    foreach ($scope->childNodes as $child) {
        if (!($child instanceof DOMElement)) continue;
        $tag = strtolower($child->tagName);
        if ($tag === 'template') continue;            // hidden loop-item skeleton

        if ($child->hasAttribute('data-slot')) {
            $items = [];
            foreach ($child->childNodes as $bn) {
                if (!($bn instanceof DOMElement) || !$bn->hasAttribute('data-block')) continue;
                $items[] = ['block' => $bn->getAttribute('data-block'), 'data' => bcms_dom_extract($bn)];
            }
            $out[$child->getAttribute('data-slot')] = $items;
            continue;
        }

        if ($child->hasAttribute('data-loop')) {
            $items = [];
            foreach ($child->childNodes as $it) {
                if (!($it instanceof DOMElement) || strtolower($it->tagName) === 'template') continue;
                if (strpos(' ' . $it->getAttribute('class') . ' ', ' bcms-item ') === false) continue;
                $items[] = bcms_dom_extract($it);
            }
            $out[$child->getAttribute('data-loop')] = $items;
            continue;
        }

        if ($child->hasAttribute('data-type')) {
            $type  = $child->getAttribute('data-type');
            $field = $child->getAttribute('data-field');
            if ($type === 'text') {
                $out[$field] = $child->textContent;
            } elseif ($type === 'rich') {
                $out[$field] = bcms_inner_html($child);
            } elseif ($type === 'image') {
                $out[$field] = $child->getAttribute('src');
                $alt = $child->getAttribute('alt');
                $altField = $child->getAttribute('data-alt-field');
                if ($altField !== '') $out[$altField] = $alt;
                elseif ($alt !== '')  $out[$field . '_alt'] = $alt;
            } elseif ($type === 'link') {
                $out[$field] = $child->getAttribute('href');
                $textField = $child->getAttribute('data-text-field');
                if ($textField !== '') $out[$textField] = $child->textContent;
                else                   $out[$field . '__text'] = $child->textContent;
            }
            continue;                                  // fields are leaves
        }

        foreach (bcms_dom_extract($child) as $k => $v) $out[$k] = $v; // passthrough container
    }
    return $out;
}

// Resolve legacy <urlkey>__text placeholders to their real text key via the
// block's link schema, recursing into loop item arrays.
function bcms_resolve_legacy_links(array $data, array $linkMap): array
{
    $out = [];
    foreach ($data as $k => $v) {
        if (is_array($v)) {
            $out[$k] = array_map(
                static fn($item) => is_array($item) ? bcms_resolve_legacy_links($item, $linkMap) : $item,
                $v
            );
            continue;
        }
        if (is_string($k) && str_ends_with($k, '__text')) {
            $urlKey = substr($k, 0, -6);
            $textKey = $linkMap[$urlKey] ?? null;
            if ($textKey !== null) { $out[$textKey] = $v; continue; }
            continue; // unknown link text key — drop the placeholder
        }
        $out[$k] = $v;
    }
    return $out;
}

// Convert a rendered page's HTML into a page document (best-effort migration).
function bcms_html_to_doc(string $base, string $html): array
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);

    $title = '';
    if (($t = $xp->query('//title')->item(0))) $title = trim($t->textContent);

    $meta = [];
    foreach ($xp->query('//meta[@name="description"]') as $m) $meta['description'] = $m->getAttribute('content');
    foreach ($xp->query('//meta[@name="robots"]') as $m) $meta['robots'] = $m->getAttribute('content');
    foreach ($xp->query('//link[@rel="canonical"]') as $m) $meta['canonical'] = $m->getAttribute('href');
    foreach ($xp->query('//meta[starts-with(@property,"og:")]') as $m) $meta[$m->getAttribute('property')] = $m->getAttribute('content');

    $blocks = [];
    $content = $xp->query('//*[@data-bcms-content]')->item(0);
    if ($content) {
        foreach ($content->childNodes as $child) {
            if (!($child instanceof DOMElement) || !$child->hasAttribute('data-block')) continue;
            $name = $child->getAttribute('data-block');
            $data = bcms_dom_extract($child);
            if (bcms_valid_slug($name)) {
                $data = bcms_resolve_legacy_links($data, bcms_block_link_text_keys(bcms_block_file($base, $name)));
            }
            $blocks[] = ['block' => $name, 'data' => $data];
        }
    }

    return ['layout' => 'default', 'title' => $title, 'meta' => $meta, 'blocks' => $blocks];
}
