# Nested Block Slots Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let container blocks declare droppable `@slot` regions that hold other blocks, with arbitrary nesting depth and full live-editor support.

**Architecture:** Extends the existing flat, data-driven model (`page.json` = `{layout,title,meta,blocks:[{block,data}]}`). A slot's children are stored as `[{block,data},…]` inside the parent block's `data` bag, keyed by the slot name — exactly how `@foreach` loops and `@options` already live there, so the top-level page schema is unchanged. The compiler emits `data-slot` markers + a recursive `bcms_render_child()` call; the Renderer becomes base-aware and registers a render context so child rendering can recurse; the editor serializes `data-slot` regions recursively.

**Tech Stack:** PHP 8 (no framework, no Composer), a Blade-flavoured template compiler in `cms/engine/`, vanilla-JS editor bundled with esbuild (`cms/editor-src/editor.js` → `cms/assets/editor.js`, built with `npm run build`).

## Global Constraints

- PHP side stays **dependency-free** (no Composer, no PHPUnit). Engine tests are plain PHP scripts run with `php`.
- Block templates must **not** reference the CMS chrome palette (`--c-*`, `--panel`, `--accent`); blocks choose their own colors.
- Do **not** hand-write `data-field` / `data-type` / `data-loop` / `data-slot` markers in templates — the compiler emits them.
- Block reference grammar: `name` or `group/name` — exactly one optional path segment, chars `[a-z0-9-]`. No `..`, no leading/trailing/double slash.
- `BCMS_MAX_DEPTH = 10` caps render and save recursion.
- The editor injects all its UI into a shadow DOM; nothing editor-specific is written into page content. Slot affordances are floating overlays, never injected into the content.
- After any `cms/editor-src/editor.js` change, rebuild: `cd cms && npm run build`.
- Run the dev server with `php -S 127.0.0.1:8910 index.php` from the project root.

---

## File Structure

| File | Responsibility | Change |
| --- | --- | --- |
| `cms/engine/paths.php` | path/slug/ref validation | add `bcms_valid_block_ref` |
| `cms/engine/page.php` | page model, block discovery, render helpers | namespaced discovery + metadata, `bcms_render_child` + depth, recursive save sanitizer, recursive staleness, `data-slot` in `bcms_dom_extract` |
| `cms/engine/Compiler.php` | template → PHP | strip `@inline`, compile `@slot` |
| `cms/engine/Renderer.php` | render compiled template | base-aware + render context |
| `cms/app.php` | front controller wiring | `new Renderer($compiler, $BASE)` |
| `cms/engine/api.php` | JSON API | `/api/blocks` metadata, namespaced `/api/block`, recursive save validation |
| `cms/editor-src/editor.js` | live editor (source) | recursive serialize, options-carrier scoping, slot targeting + picker + add affordance |
| `cms/assets/editor.js` | built bundle | rebuilt |
| `cms/tests/lib.php` | tiny assert harness | new |
| `cms/tests/*_test.php` | engine tests | new |
| `cms/tests/fixtures/blocks/**` | test block templates | new |
| `blocks/**` | demo container + group/inline blocks | new |
| `AGENTS.md` | author docs | document the feature |

---

## Task 1: Test harness + block-ref validation + namespaced discovery

**Files:**
- Create: `cms/tests/lib.php`, `cms/tests/blocks_test.php`
- Create fixtures: `cms/tests/fixtures/blocks/headline.blade.php`, `cms/tests/fixtures/blocks/cards/stat.blade.php`
- Modify: `cms/engine/paths.php` (add `bcms_valid_block_ref` after `bcms_valid_slug`, ~line 9)
- Modify: `cms/engine/page.php` (`bcms_block_names` ~lines 37-45; add `bcms_block_meta`)

**Interfaces:**
- Produces: `bcms_valid_block_ref(string $ref): bool`; `bcms_block_names(string $base): array` (now returns refs incl. `group/name`); `bcms_block_meta(string $base, string $ref): array` → `['name','label','inline'=>bool,'content'=>bool,'group'=>?string]`.

- [ ] **Step 1: Create the assert harness**

`cms/tests/lib.php`:
```php
<?php
// Minimal assertion harness for engine tests (no framework dependency).
$GLOBALS['__t_fail'] = 0; $GLOBALS['__t_pass'] = 0;
function t_ok(bool $cond, string $msg): void {
    if ($cond) { $GLOBALS['__t_pass']++; return; }
    $GLOBALS['__t_fail']++; fwrite(STDERR, "FAIL: $msg\n");
}
function t_eq($a, $b, string $msg): void { t_ok($a === $b, $msg . " (got " . var_export($a, true) . ")"); }
function t_contains(string $h, string $n, string $msg): void { t_ok(strpos($h, $n) !== false, $msg . " — missing: $n"); }
function t_done(): void {
    echo "pass={$GLOBALS['__t_pass']} fail={$GLOBALS['__t_fail']}\n";
    exit($GLOBALS['__t_fail'] === 0 ? 0 : 1);
}
// Load the engine against a chosen $BASE fixture root.
function t_boot(string $base): void {
    require_once __DIR__ . '/../engine/helpers.php';
    require_once __DIR__ . '/../engine/paths.php';
    require_once __DIR__ . '/../engine/Compiler.php';
    require_once __DIR__ . '/../engine/Renderer.php';
    require_once __DIR__ . '/../engine/page.php';
    $GLOBALS['T_BASE'] = $base;
}
```

- [ ] **Step 2: Create fixture blocks**

`cms/tests/fixtures/blocks/headline.blade.php`:
```php
@inline
@defaults(['text' => 'A headline'])
<h2 class="bc-hl" data-block="headline">{{ $text }}</h2>
```

`cms/tests/fixtures/blocks/cards/stat.blade.php`:
```php
@defaults(['value' => '0', 'label' => 'metric'])
<div class="bc-stat" data-block="cards/stat"><b>{{ $value }}</b> <span>{{ $label }}</span></div>
```

- [ ] **Step 3: Write the failing test**

`cms/tests/blocks_test.php`:
```php
<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];

// ref validation
t_ok(bcms_valid_block_ref('headline'), 'flat ref valid');
t_ok(bcms_valid_block_ref('cards/stat'), 'group ref valid');
t_ok(!bcms_valid_block_ref('../etc'), 'traversal rejected');
t_ok(!bcms_valid_block_ref('a/b/c'), 'two segments rejected');
t_ok(!bcms_valid_block_ref('/headline'), 'leading slash rejected');
t_ok(!bcms_valid_block_ref('Cards/Stat'), 'uppercase rejected');

// discovery includes one subfolder level
$names = bcms_block_names($base);
t_ok(in_array('headline', $names, true), 'flat discovered');
t_ok(in_array('cards/stat', $names, true), 'group discovered');

// metadata
$hl = bcms_block_meta($base, 'headline');
t_eq($hl['inline'], true, 'flat @inline -> inline');
t_eq($hl['content'], true, 'flat -> content');
t_eq($hl['group'], null, 'flat -> no group');
$stat = bcms_block_meta($base, 'cards/stat');
t_eq($stat['inline'], true, 'group block -> inline');
t_eq($stat['content'], false, 'group block -> not content');
t_eq($stat['group'], 'cards', 'group name');
t_done();
```

- [ ] **Step 4: Run it, verify it fails**

Run: `php cms/tests/blocks_test.php`
Expected: fatal error / FAIL (functions/behavior missing).

- [ ] **Step 5: Add `bcms_valid_block_ref`** in `cms/engine/paths.php` after `bcms_valid_slug`:
```php
// A block reference is a slug, optionally one '<group>/<name>' segment. Rules out
// '.', '..', empty segments and traversal — the same guarantees as bcms_valid_slug.
function bcms_valid_block_ref(string $r): bool
{
    return (bool)preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)?$#', $r);
}
```

- [ ] **Step 6: Extend discovery + add metadata** in `cms/engine/page.php`.

Replace `bcms_block_names` (lines ~37-45) with:
```php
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
```

- [ ] **Step 7: Run the test, verify it passes**

Run: `php cms/tests/blocks_test.php`
Expected: `pass=15 fail=0`, exit 0.

- [ ] **Step 8: Commit**
```bash
git add cms/tests cms/engine/paths.php cms/engine/page.php
git commit -m "feat: block-ref validation + namespaced block discovery"
```

---

## Task 2: Compiler — strip `@inline`, compile `@slot`

**Files:**
- Modify: `cms/engine/Compiler.php` (`compileString`, after the `@options` extraction ~line 51, and a new slot pass before `compileInline` ~line 75)
- Create: `cms/tests/compiler_test.php`

**Interfaces:**
- Consumes: nothing new.
- Produces: compiled output where `@slot($body[, [...]])` becomes a `<div class="bcms-slot" data-slot="body" [data-slot-accept="..."]>` wrapping a `foreach` that calls `bcms_render_child($__c)`; `@inline` is removed.

- [ ] **Step 1: Write the failing test**

`cms/tests/compiler_test.php`:
```php
<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$c = new Compiler(sys_get_temp_dir() . '/bcms-test-cache');

$out = $c->compileString("@inline\n<section data-block=\"x\">@slot(\$body)</section>");
t_ok(strpos($out, '@inline') === false, '@inline stripped');
t_contains($out, 'class="bcms-slot" data-slot="body"', 'slot marker emitted');
t_contains($out, 'bcms_render_child($__c)', 'render-child call emitted');
t_contains($out, '($body ?? [])', 'iterates the slot var with fallback');
t_ok(strpos($out, 'data-slot-accept') === false, 'no accept attr when unrestricted');

$out2 = $c->compileString("<section data-block=\"x\">@slot(\$body, ['headline', 'cards/*'])</section>");
t_contains($out2, 'data-slot-accept="headline,cards/*"', 'accept whitelist baked from literal');
t_done();
```

- [ ] **Step 2: Run it, verify it fails**

Run: `php cms/tests/compiler_test.php`
Expected: FAIL (`@inline` not stripped, no slot markup).

- [ ] **Step 3: Strip `@inline`** — in `Compiler::compileString`, immediately after the `@options` block (after line ~51, before the loops pass):
```php
        // 2c. @inline — a role marker for discovery only; it emits no markup.
        $s = preg_replace('/@inline\b[ \t]*\r?\n?/', '', $s, 1);
```

- [ ] **Step 4: Compile `@slot`** — add a pass after the loops `preg_replace_callback` (after line ~73), before `// 4. Inline directives`:
```php
        // 3b. @slot($var) / @slot($var, ['name','group/*']) — a droppable region of
        // nested blocks. Children live in $var (an array of {block,data}); each is
        // rendered recursively via bcms_render_child. The optional second arg is a
        // PHP array literal of accepted refs/globs, baked into data-slot-accept.
        $s = preg_replace_callback(
            '/@slot\s*\(\s*\$(\w+)\s*(?:,\s*(\[[^\]]*\]))?\s*\)/s',
            function ($m) {
                $var = $m[1];
                $accept = '';
                if (!empty($m[2]) && preg_match_all('/[\'"]([^\'"]+)[\'"]/', $m[2], $am)) {
                    $accept = implode(',', $am[1]);
                }
                $acceptAttr = $accept !== '' ? ' data-slot-accept="' . $accept . '"' : '';
                return '<div class="bcms-slot" data-slot="' . $var . '"' . $acceptAttr . '>'
                    . '<?php foreach (($' . $var . ' ?? []) as $__c): ?>'
                    . '<?= bcms_render_child($__c) ?>'
                    . '<?php endforeach; ?>'
                    . '</div>';
            },
            $s
        );
```

- [ ] **Step 5: Run the test, verify it passes**

Run: `php cms/tests/compiler_test.php`
Expected: `pass=6 fail=0`.

- [ ] **Step 6: Commit**
```bash
git add cms/engine/Compiler.php cms/tests/compiler_test.php
git commit -m "feat: compile @slot regions and strip @inline"
```

---

## Task 3: Renderer context + `bcms_render_child` + depth guard

**Files:**
- Modify: `cms/engine/Renderer.php` (constructor + `render`)
- Modify: `cms/engine/page.php` (add `BCMS_MAX_DEPTH` const + `bcms_render_child`)
- Modify: `cms/app.php` (line 22: `new Renderer($compiler, $BASE)`)
- Create: `cms/tests/render_test.php`
- Create fixture: `cms/tests/fixtures/blocks/panel.blade.php` (a container with a slot)

**Interfaces:**
- Consumes: `bcms_block_file`, `bcms_valid_block_ref`.
- Produces: `Renderer::__construct(Compiler $c, string $base = '')`; during any `render()` the active context lives in `$GLOBALS['__bcms_ctx'] = ['base','renderer','depth']`. `bcms_render_child(array $child): string`.

- [ ] **Step 1: Create the container fixture**

`cms/tests/fixtures/blocks/panel.blade.php`:
```php
@defaults(['body' => []])
<section class="bc-panel" data-block="panel">@slot($body)</section>
```

- [ ] **Step 2: Write the failing test**

`cms/tests/render_test.php`:
```php
<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];
$c = new Compiler(sys_get_temp_dir() . '/bcms-test-cache');
$r = new Renderer($c, $base);

// Render a panel containing a headline + a grouped stat card.
$data = ['body' => [
    ['block' => 'headline',   'data' => ['text' => 'Hello']],
    ['block' => 'cards/stat', 'data' => ['value' => '12k', 'label' => 'users']],
]];
$html = $r->render(bcms_block_file($base, 'panel'), $data);
t_contains($html, 'data-slot="body"', 'slot wrapper present');
t_contains($html, 'data-block="headline"', 'nested headline rendered');
t_contains($html, 'Hello', 'nested headline content');
t_contains($html, 'data-block="cards/stat"', 'nested grouped block rendered');
t_contains($html, '12k', 'nested stat value');

// Depth guard: a self-nesting block must terminate, not infinite-loop.
$self = ['body' => [['block' => 'panel', 'data' => ['body' => [['block' => 'panel', 'data' => []]]]]]];
$deep = $r->render(bcms_block_file($base, 'panel'), $self);
t_ok(is_string($deep), 'self-nesting terminates and returns a string');
t_done();
```

- [ ] **Step 3: Run it, verify it fails**

Run: `php cms/tests/render_test.php`
Expected: FAIL — `bcms_render_child` undefined; nested blocks not rendered.

- [ ] **Step 4: Make the Renderer base-aware + context-setting**

Replace `cms/engine/Renderer.php` body of the class:
```php
class Renderer
{
    private Compiler $compiler;
    private string $base;

    public function __construct(Compiler $compiler, string $base = '')
    {
        $this->compiler = $compiler;
        $this->base = $base;
    }

    // Render $templatePath with $data. Registers an active render context so nested
    // blocks (bcms_render_child) can recurse; restores the previous context after.
    public function render(string $templatePath, ?array $data = null): string
    {
        $prev  = $GLOBALS['__bcms_ctx'] ?? null;
        $depth = ($prev['depth'] ?? 0) + 1;
        $GLOBALS['__bcms_ctx'] = ['base' => $this->base, 'renderer' => $this, 'depth' => $depth];
        try {
            if ($depth > BCMS_MAX_DEPTH) return '';
            $compiledPath = $this->compiler->compile($templatePath);
            $level = error_reporting();
            error_reporting($level & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
            $html = (static function (string $__file, ?array $__data) {
                ob_start();
                include $__file;
                return ob_get_clean();
            })($compiledPath, $data);
            error_reporting($level);
            return $html;
        } finally {
            $GLOBALS['__bcms_ctx'] = $prev;
        }
    }
}
```

- [ ] **Step 5: Add the const + helper** at the top of `cms/engine/page.php` (after the `<?php` header comment, before the first function):
```php
// Cap on nested-block render/save recursion (guards against cyclic page data).
const BCMS_MAX_DEPTH = 10;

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
```

- [ ] **Step 6: Wire the base into app.php** — `cms/app.php` line 22:
```php
$renderer = new Renderer($compiler, $BASE);
```

- [ ] **Step 7: Run the test, verify it passes**

Run: `php cms/tests/render_test.php`
Expected: `pass=6 fail=0` (no timeout/segfault from the depth case).

- [ ] **Step 8: Commit**
```bash
git add cms/engine/Renderer.php cms/engine/page.php cms/app.php cms/tests/render_test.php cms/tests/fixtures
git commit -m "feat: recursive nested-block rendering with depth guard"
```

---

## Task 4: Recursive save sanitizer, staleness, and DOM-extract parity

**Files:**
- Modify: `cms/engine/page.php` (add `bcms_is_block_list`, `bcms_sanitize_blocks`, `bcms_sanitize_block_data`, `bcms_doc_block_refs`; update `bcms_doc_html_stale` ~lines 121-142; add `data-slot` branch to `bcms_dom_extract` ~line 207)
- Create: `cms/tests/save_test.php`

**Interfaces:**
- Produces: `bcms_is_block_list(array $v): bool`; `bcms_sanitize_blocks(string $base, array $blocks, int $depth = 0): array` → cleaned `[{block,data},…]` dropping invalid/missing refs and capping depth; `bcms_doc_block_refs(array $blocks): array` → flat list of every block ref used (incl. nested).

- [ ] **Step 1: Write the failing test**

`cms/tests/save_test.php`:
```php
<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];

// A slot child-list is recognised; loop-item bags and scalars are not.
t_eq(bcms_is_block_list([['block' => 'headline', 'data' => []]]), true, 'block list recognised');
t_eq(bcms_is_block_list([['title' => 'x', 'text' => 'y']]), false, 'loop item bag is not a block list');
t_eq(bcms_is_block_list([]), false, 'empty array is not a block list');

// Sanitizer keeps valid nested blocks, drops unknown ones, preserves scalars.
$in = [['block' => 'panel', 'data' => [
    'body' => [
        ['block' => 'headline', 'data' => ['text' => 'Hi']],
        ['block' => 'nope',     'data' => []],            // unknown -> dropped
    ],
    'caption' => 'keep me',
]]];
$out = bcms_sanitize_blocks($base, $in);
t_eq(count($out), 1, 'top block kept');
t_eq($out[0]['data']['caption'], 'keep me', 'scalar preserved');
t_eq(count($out[0]['data']['body']), 1, 'unknown nested block dropped');
t_eq($out[0]['data']['body'][0]['block'], 'headline', 'valid nested block kept');

// Every nested ref is surfaced for staleness checks.
$refs = bcms_doc_block_refs($out);
t_ok(in_array('panel', $refs, true) && in_array('headline', $refs, true), 'nested refs collected');
t_done();
```

- [ ] **Step 2: Run it, verify it fails**

Run: `php cms/tests/save_test.php`
Expected: FAIL (functions undefined).

- [ ] **Step 3: Add the sanitizer + ref collector** in `cms/engine/page.php` (near the other helpers, e.g. after `bcms_save_doc`):
```php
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
```

- [ ] **Step 4: Update staleness to recurse** — replace the block loop in `bcms_doc_html_stale` (lines ~135-140) with:
```php
    foreach (array_unique(bcms_doc_block_refs($doc['blocks'] ?? [])) as $name) {
        if (!bcms_valid_block_ref($name)) continue;
        $f = bcms_block_file($base, $name);
        if (is_file($f) && filemtime($f) > $h) return true;
    }
    return false;
```

- [ ] **Step 5: Add the `data-slot` branch to `bcms_dom_extract`** (migration parity) — in `cms/engine/page.php`, inside the `foreach` of `bcms_dom_extract`, right before the `if ($child->hasAttribute('data-loop'))` block:
```php
        if ($child->hasAttribute('data-slot')) {
            $items = [];
            foreach ($child->childNodes as $bn) {
                if (!($bn instanceof DOMElement) || !$bn->hasAttribute('data-block')) continue;
                $items[] = ['block' => $bn->getAttribute('data-block'), 'data' => bcms_dom_extract($bn)];
            }
            $out[$child->getAttribute('data-slot')] = $items;
            continue;
        }
```

- [ ] **Step 6: Run the test, verify it passes**

Run: `php cms/tests/save_test.php`
Expected: `pass=9 fail=0`.

- [ ] **Step 7: Commit**
```bash
git add cms/engine/page.php cms/tests/save_test.php
git commit -m "feat: recursive save sanitizer, staleness, and DOM-extract parity"
```

---

## Task 5: API — block metadata, namespaced instance, recursive save validation

**Files:**
- Modify: `cms/engine/api.php` (`/api/blocks` ~lines 6-12; `/api/block` ~lines 15-25; `/api/save` block loop ~lines 53-60)

**Interfaces:**
- Consumes: `bcms_block_meta`, `bcms_valid_block_ref`, `bcms_sanitize_blocks`.
- Produces: `GET /api/blocks` → `[{name,label,inline,content,group}]`; `GET /api/block?name=group/name` renders a namespaced instance; `POST /api/save` accepts nested blocks.

- [ ] **Step 1: Richer `/api/blocks`** — replace lines ~6-12:
```php
// GET /api/blocks — available blocks with role metadata (content/inline/group).
if ($path === '/api/blocks' && $method === 'GET') {
    $blocks = [];
    foreach (bcms_block_names($BASE) as $name) {
        $blocks[] = bcms_block_meta($BASE, $name);
    }
    bcms_json($blocks);
}
```

- [ ] **Step 2: Namespaced `/api/block`** — in the `/api/block` handler (~lines 15-25) change the two `bcms_valid_slug($name)` guards to `bcms_valid_block_ref($name)`:
```php
if ($path === '/api/block' && $method === 'GET') {
    $name = (string)($_GET['name'] ?? '');
    if (!bcms_valid_block_ref($name)) {
        bcms_json(['error' => 'bad name'], 400);
    }
    $file = bcms_block_file($BASE, $name);
    if (!file_exists($file)) {
        bcms_json(['error' => 'not found'], 404);
    }
    bcms_json(['html' => $renderer->render($file, null)]);
}
```

- [ ] **Step 3: Recursive save validation** — replace the `$blocks` build loop in `/api/save` (lines ~53-60) with:
```php
    $blocks = bcms_sanitize_blocks($BASE, $in['blocks']);
```
(Removes the per-block 400; invalid/unknown blocks at any depth are dropped, consistent with how unknown data keys are already ignored.)

- [ ] **Step 4: Manual API check** (dev server running: `php -S 127.0.0.1:8910 index.php`, logged in so `$_SESSION['bcms_auth']`; for a quick unauthenticated shape check use the engine tests instead). With a session cookie:

Run:
```bash
curl -s 'http://127.0.0.1:8910/api/blocks' --cookie "$COOKIE" | head -c 400
```
Expected: JSON array of objects each with `name,label,inline,content,group`.

- [ ] **Step 5: Commit**
```bash
git add cms/engine/api.php
git commit -m "feat: API block metadata, namespaced instances, recursive save"
```

---

## Task 6: Demo blocks + end-to-end render integration test

**Files:**
- Create: `blocks/section.blade.php` (container with a slot), `blocks/content/headline.blade.php`, `blocks/content/rich.blade.php`, `blocks/content/image.blade.php` (group `content`, inline)
- Modify: `blocks/text.blade.php` — add `@inline` (make the existing text block reusable as a shared inline block) — optional but proves the flat-`@inline` path
- Create: `cms/tests/integration_test.php`

**Interfaces:**
- Consumes: the real `blocks/` templates; `bcms_render_doc`.

- [ ] **Step 1: Create the container block** `blocks/section.blade.php`:
```php
@defaults([
  'body' => [
    ['block' => 'content/headline', 'data' => ['text' => 'A flexible section']],
    ['block' => 'content/rich',     'data' => ['body' => '<p>Drop blocks into this section.</p>']],
  ],
])
<section class="bc-section" data-block="section">
  <style>
    .bc-section{background:#fff;color:#25303F}
    .bc-section__inner{max-width:960px;margin:0 auto;padding:64px 24px;display:flex;flex-direction:column;gap:28px}
  </style>
  <div class="bc-section__inner">
    @slot($body, ['content/*'])
  </div>
</section>
```

- [ ] **Step 2: Create the group/inline blocks.**

`blocks/content/headline.blade.php`:
```php
@defaults(['text' => 'Headline'])
<h2 class="bc-c-headline" data-block="content/headline">
  <style>.bc-c-headline{font-family:"Fraunces",Georgia,serif;margin:0;font-size:1.9rem;line-height:1.2;color:#1f2a38}</style>
  {{ $text }}
</h2>
```

`blocks/content/rich.blade.php`:
```php
@defaults(['body' => '<p>Rich text.</p>'])
<div class="bc-c-rich" data-block="content/rich">
  <style>.bc-c-rich{font-size:1.07rem;line-height:1.7;color:#5a6573}.bc-c-rich a{color:#557AB0}</style>
  @rich($body)
</div>
```

`blocks/content/image.blade.php`:
```php
@defaults(['image' => '/media/placeholder.svg'])
<figure class="bc-c-image" data-block="content/image" style="margin:0">
  <style>.bc-c-image img{display:block;width:100%;height:auto;border-radius:14px}</style>
  @image($image)
</figure>
```

- [ ] **Step 3: Mark the flat text block inline** — add `@inline` as the **first line** of `blocks/text.blade.php` (above `@defaults`).

- [ ] **Step 4: Write the integration test**

`cms/tests/integration_test.php` (renders against the real project blocks, so it boots with the project root as base):
```php
<?php
require __DIR__ . '/lib.php';
t_boot(dirname(__DIR__, 2));        // project root (has blocks/ + layouts/)
$base = $GLOBALS['T_BASE'];
$c = new Compiler(sys_get_temp_dir() . '/bcms-int-cache');
$r = new Renderer($c, $base);

$doc = [
  'layout' => 'default', 'title' => 'Demo', 'meta' => [],
  'blocks' => [
    ['block' => 'section', 'data' => ['body' => [
      ['block' => 'content/headline', 'data' => ['text' => 'Nested works']],
      ['block' => 'content/image',    'data' => ['image' => '/media/placeholder.svg']],
    ]]],
  ],
];
$html = bcms_render_doc($r, $base, $doc);
t_contains($html, 'data-block="section"', 'container rendered');
t_contains($html, 'data-slot="body"', 'slot present');
t_contains($html, 'data-block="content/headline"', 'nested headline rendered in slot');
t_contains($html, 'Nested works', 'nested content present');
t_contains($html, 'data-block="content/image"', 'nested image rendered in slot');

// Round-trip through the sanitizer (mimics the save path) — structure survives.
$clean = bcms_sanitize_blocks($base, $doc['blocks']);
t_eq($clean[0]['data']['body'][0]['block'], 'content/headline', 'sanitizer preserves nested order');
t_eq(count($clean[0]['data']['body']), 2, 'both nested blocks preserved');
t_done();
```

- [ ] **Step 5: Run it, verify it passes**

Run: `php cms/tests/integration_test.php`
Expected: `pass=7 fail=0`.

- [ ] **Step 6: Run the whole engine suite**

Run: `for f in cms/tests/*_test.php; do echo "== $f"; php "$f" || break; done`
Expected: every file prints `fail=0`.

- [ ] **Step 7: Commit**
```bash
git add blocks/section.blade.php blocks/content blocks/text.blade.php cms/tests/integration_test.php
git commit -m "feat: demo container + content group blocks, integration test"
```

---

## Task 7: Editor — recursive serialization + options-carrier scoping

**Files:**
- Modify: `cms/editor-src/editor.js` (`readBlockOptions` ~lines 696-702; `reposition` options-button check ~line 515; `extractData` ~lines 1178-1218; `serializeBlocks` ~lines 1220-1231)

**Interfaces:**
- Consumes: existing `extractData`, `readBlockOptions`, `optionValue`.
- Produces: `serializeBlock(el)` → `{block, data}` (folds in options); `extractData` handles `data-slot` → array of `serializeBlock`; `serializeBlocks` reads only **direct** content children.

> No JS unit harness exists; this task is verified by the server-side round-trip (Task 9) plus the manual editor checklist. Make the edits exactly as written.

- [ ] **Step 1: Scope the options carrier to its own block.** Replace `readBlockOptions` (lines ~696-702):
```js
    readBlockOptions(block) {
      if (!block) return null;
      var carriers = block.querySelectorAll('.bcms-options');
      for (var i = 0; i < carriers.length; i++) {
        if (carriers[i].closest('[data-block]') === block) {
          try { return JSON.parse(carriers[i].textContent || '{}').schema || []; }
          catch (e) { return []; }
        }
      }
      return null;
    }
```

- [ ] **Step 2: Fix the options-button visibility** in `reposition` (line ~515). Replace:
```js
        if (this.optionsBtn) this.optionsBtn.style.display = block.querySelector('.bcms-options') ? '' : 'none';
```
with:
```js
        if (this.optionsBtn) this.optionsBtn.style.display = (this.readBlockOptions(block) || []).length ? '' : 'none';
```

- [ ] **Step 3: Add `serializeBlock` + slot-aware `extractData`.** Replace `extractData` (lines ~1178-1218) with:
```js
    // Serialize one block element to {block, data}: its fields/loops/slots plus
    // its @options values. Used at the top level and recursively for slot children.
    serializeBlock(el) {
      var data = this.extractData(el);
      (this.readBlockOptions(el) || []).forEach((opt) => {
        if (opt && opt.key) data[opt.key] = this.optionValue(el, opt);
      });
      return { block: el.getAttribute('data-block'), data: data };
    }

    extractData(scope) {
      var self = this;
      var out = {};
      Array.prototype.forEach.call(scope.children, function (child) {
        if (child.tagName.toLowerCase() === 'template') return;   // loop-item skeleton
        if (child.hasAttribute('data-block')) return;             // nested block (handled via its slot)

        if (child.hasAttribute('data-slot')) {
          var kids = [];
          Array.prototype.forEach.call(child.children, function (c) {
            if (c.nodeType === 1 && c.hasAttribute('data-block')) kids.push(self.serializeBlock(c));
          });
          out[child.getAttribute('data-slot')] = kids;
          return;
        }

        if (child.hasAttribute('data-loop')) {
          var items = [];
          Array.prototype.forEach.call(child.children, function (it) {
            if (it.tagName.toLowerCase() === 'template') return;
            if (!it.classList.contains('bcms-item')) return;
            items.push(self.extractData(it));
          });
          out[child.getAttribute('data-loop')] = items;
          return;
        }

        if (child.hasAttribute('data-type')) {
          var type = child.getAttribute('data-type');
          var field = child.getAttribute('data-field');
          if (type === 'text') {
            out[field] = child.textContent;
          } else if (type === 'rich') {
            out[field] = self.richHtml(child);
          } else if (type === 'image') {
            out[field] = child.getAttribute('src') || '';
            var altField = child.getAttribute('data-alt-field');
            if (altField) out[altField] = child.getAttribute('alt') || '';
          } else if (type === 'link') {
            out[field] = child.getAttribute('href') || '';
            var textField = child.getAttribute('data-text-field');
            if (textField) out[textField] = child.textContent;
          }
          return;                                  // fields are leaves
        }

        var inner = self.extractData(child);         // passthrough container
        for (var k in inner) out[k] = inner[k];
      });
      return out;
    }
```

- [ ] **Step 4: Top-level serialize uses direct children.** Replace `serializeBlocks` (lines ~1220-1231):
```js
    serializeBlocks() {
      var self = this, out = [];
      Array.prototype.forEach.call(this.contentEl.children, function (el) {
        if (el.nodeType === 1 && el.hasAttribute('data-block')) out.push(self.serializeBlock(el));
      });
      return out;
    }
```

- [ ] **Step 5: Rebuild + smoke check (no nesting regression).**

Run: `cd cms && npm run build`
Expected: writes `assets/editor.js`, exit 0. (Full editing verification is Task 9.)

- [ ] **Step 6: Commit**
```bash
git add cms/editor-src/editor.js cms/assets/editor.js
git commit -m "feat: recursive block serialization + scoped options carrier"
```

---

## Task 8: Editor — slot targeting, add affordance, slot-scoped picker

**Files:**
- Modify: `cms/editor-src/editor.js` (`buildUI` ~lines 116-173; `updateTargets` ~lines 484-494; `setActive`/`reposition` ~lines 504-529; block toolbar "add" action ~line 149; `openBlockPicker`/`insertBlock` ~lines 1023-1054)
- Modify: `cms/assets/editor.css` (add `.slotadd` styles near `.emptydrop`)

**Interfaces:**
- Consumes: `floater`, `placeBelowRect`, `anchorRect`, `insertBlock`, `/api/blocks` metadata.
- Produces: `activeSlot` tracking; `openSlotPicker(slot, after)`; `insertBlockInto(slot, name, after)`; slot add overlay.

- [ ] **Step 1: Track the active slot.** In `updateTargets` (after computing `item`, ~line 490) add:
```js
      var sl = el.closest('[data-slot]');
      this.activeSlot = sl || null;
```
And extend `setActive` (line ~504-508):
```js
    setActive(block, item) {
      this.activeBlock = block;
      this.activeItem = item;
      this.reposition();
    }
```
(unchanged — `activeSlot` is set in `updateTargets`; ensure `scheduleClear`'s `setActive(null,null)` also clears it by adding `this.activeSlot = null;` at the top of `setActive`.)

- [ ] **Step 2: Build the slot add overlay.** In `buildUI`, after the `emptyDrop` block (~line 172), add:
```js
      // Floating "add block" control for the hovered slot (a dashed dropzone when
      // the slot is empty, a compact button when it has children). Shadow-DOM only.
      this.slotAdd = h('div', { class: 'slotadd bcms-keep' });
      this.slotAdd.appendChild(icon('add', 18));
      this.slotAdd.appendChild(h('span', { class: 'slotadd__label' }, 'Add block'));
      this.slotAdd.style.display = 'none';
      this.slotAdd.addEventListener('click', () => {
        if (this.activeSlot) this.openSlotPicker(this.activeSlot, null);
      });
      this.root.appendChild(this.slotAdd);
```

- [ ] **Step 3: Position the slot overlay.** In `reposition`, before the final `if (!block)` line (~line 527), add:
```js
      if (this.slotAdd) {
        var slot = this.activeSlot;
        if (slot && document.contains(slot)) {
          var sr = slot.getBoundingClientRect();
          var empty = !slot.querySelector(':scope > [data-block]');
          this.slotAdd.classList.toggle('empty', empty);
          this.slotAdd.style.display = 'inline-flex';
          if (empty) {
            this.slotAdd.style.top = Math.max(BAR_H + 16, sr.top + 8) + 'px';
            this.slotAdd.style.left = (sr.left + 8) + 'px';
            this.slotAdd.style.width = Math.max(120, sr.width - 16) + 'px';
          } else {
            this.slotAdd.style.width = '';
            this.slotAdd.style.top = Math.max(BAR_H + 16, sr.bottom - 40) + 'px';
            this.slotAdd.style.left = (sr.left + 8) + 'px';
          }
        } else {
          this.slotAdd.style.display = 'none';
        }
      }
```

- [ ] **Step 4: Slot-scoped picker + insert.** After `openBlockPicker` (~line 1037) add:
```js
    // Block picker scoped to one slot: only inline-capable blocks the slot accepts
    // (its data-slot-accept whitelist of names + group/* globs, or any inline block
    // when unrestricted). Inserts the chosen block into the slot (after `after`).
    openSlotPicker(slot, after) {
      this.closeFloaters();
      var name = slot.getAttribute('data-slot');
      var acc = slot.getAttribute('data-slot-accept');
      var accept = acc ? acc.split(',') : null;
      this.setStatus('loading blocks…');
      fetch('/api/blocks').then((r) => r.json()).then((list) => {
        this.setStatus('');
        var cands = list.filter(function (b) {
          if (!b.inline) return false;
          if (!accept) return true;
          return accept.some(function (a) {
            if (a === b.name) return true;
            return a.slice(-2) === '/*' && b.group === a.slice(0, -2);
          });
        });
        var menu = this.floater('menu');
        menu.appendChild(h('div', { class: 'menu-head' }, 'Add to ' + name));
        if (!cands.length) menu.appendChild(h('div', { class: 'empty' }, 'No blocks allowed here.'));
        cands.forEach((b) => {
          menu.appendChild(btn(b.label, () => { this.insertBlockInto(slot, b.name, after); this.closeFloaters(); }));
        });
        this.root.appendChild(menu);
        placeBelowRect(menu, anchorRect(this.slotAdd && this.slotAdd.style.display !== 'none' ? this.slotAdd : slot));
      }).catch(() => this.setStatus('could not load blocks'));
    }

    insertBlockInto(slot, name, after) {
      this.setStatus('adding…');
      fetch('/api/block?name=' + encodeURIComponent(name)).then((r) => r.json()).then((res) => {
        if (!res.html) { this.setStatus(res.error || 'block not found'); return; }
        var wrap = document.createElement('div');
        wrap.innerHTML = res.html.trim();
        var node = wrap.firstElementChild;
        if (after && after.parentNode === slot) after.after(node);
        else slot.appendChild(node);
        this.initFields(node);
        this.setStatus('');
        node.scrollIntoView({ behavior: 'smooth', block: 'center' });
        this.markDirty();
        this.reposition();
      });
    }
```

- [ ] **Step 5: Make the block toolbar "add after" slot-aware.** Replace the block toolbar's add action (line ~149):
```js
        ['add', 'Add block after', (b) => this.addAfterActive(b)],
```
and add the method (next to `insertBlock`, ~line 1054):
```js
    // "Add after" the selected block: into its enclosing slot when nested,
    // otherwise as a top-level block.
    addAfterActive(anchor) {
      var b = this.activeBlock;
      if (!b) return;
      var slot = b.parentElement && b.parentElement.closest('[data-slot]');
      if (slot) this.openSlotPicker(slot, b);
      else this.openBlockPicker(anchor, b);
    }
```

- [ ] **Step 6: Style the slot overlay.** In `cms/assets/editor.css`, after the `.emptydrop` rules, add:
```css
.slotadd { position: fixed; z-index: 2147483640; display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 12px; font: 600 13px/1 system-ui, sans-serif; color: var(--accent, #6E93C9);
  background: #fff; border: 1px solid var(--panel-border, #d8e0ea); border-radius: 8px;
  box-shadow: 0 4px 14px rgba(0,0,0,.12); cursor: pointer; }
.slotadd:hover { border-color: var(--accent, #6E93C9); }
.slotadd.empty { justify-content: center; height: auto; min-height: 64px; border-style: dashed;
  background: rgba(110,147,201,.06); box-shadow: none; }
```

- [ ] **Step 7: Rebuild**

Run: `cd cms && npm run build`
Expected: exit 0, `assets/editor.js` updated.

- [ ] **Step 8: Commit**
```bash
git add cms/editor-src/editor.js cms/assets/editor.js cms/assets/editor.css
git commit -m "feat: slot targeting, add affordance, and slot-scoped picker"
```

---

## Task 9: End-to-end verification in the browser

**Files:** none (verification only). Uses the `agent-browser` skill (or manual browser) against the dev server.

- [ ] **Step 1: Seed a demo page with a nested doc.** Start the server and write a page document directly (the editor will load it):
```bash
php -S 127.0.0.1:8910 index.php &   # from project root
mkdir -p pages/demo
cat > pages/demo/page.json <<'JSON'
{ "layout": "default", "title": "Slots demo", "meta": {}, "blocks": [
  { "block": "section", "data": { "body": [
    { "block": "content/headline", "data": { "text": "Composed in a slot" } },
    { "block": "content/rich", "data": { "body": "<p>Edit me, then add a block below.</p>" } }
  ] } }
] }
JSON
```

- [ ] **Step 2: Verify public render.** Run:
```bash
curl -s 'http://127.0.0.1:8910/demo' | grep -o 'data-block="[^"]*"'
```
Expected: includes `data-block="section"`, `data-block="content/headline"`, `data-block="content/rich"`.

- [ ] **Step 3: Open the editor** at `http://127.0.0.1:8910/demo?edit=1` (log in with the password in `config.php`). Using the `agent-browser` skill, confirm each:
  - Hovering a nested block shows the block toolbar over that block (not the parent).
  - Hovering the section's empty area below its children shows the **Add block** slot affordance.
  - The slot picker lists only `content/*` blocks (headline, rich, image) — **not** `section`, `hero`, etc.
  - Add a `content/image` into the slot; it appears inside the section.
  - Reorder nested blocks with the block toolbar up/down (stays within the slot).
  - Delete a nested block; the section keeps its other children.
  - Add a nested `section` is **not** offered (whitelist excludes it) — confirms restriction.

- [ ] **Step 4: Round-trip save.** Click Save in the editor. Then verify the stored data kept the nesting:
```bash
cat pages/demo/page.json | grep -c '"block": "content/'
```
Expected: ≥ 2 (nested blocks persisted under the slot, not flattened to top level).

- [ ] **Step 5: Verify re-render equality.** Reload `http://127.0.0.1:8910/demo` (public) and confirm the nested blocks still render — no data loss across serialize → save → render.

- [ ] **Step 6: Depth sanity.** Temporarily nest a `section` inside the slot via the editor (allowed only if you widen the whitelist) OR craft a 12-deep `section` chain in `page.json` and load `/deeppage` — confirm the page renders (truncated at depth 10) and does not hang.

- [ ] **Step 7: Clean up the scratch page** if it shouldn't ship:
```bash
rm -rf pages/demo
```

- [ ] **Step 8: Commit** any fixups discovered during verification (if none, skip).
```bash
git add -A && git commit -m "fix: nested-slot editor verification fixups"
```

---

## Task 10: Document the feature in AGENTS.md

**Files:**
- Modify: `AGENTS.md` (add to the directives table and "Creating a block"; add a "Nested blocks (slots)" section; note rules)

**Interfaces:** docs only.

- [ ] **Step 1: Add the new directives to the table** in `AGENTS.md` (the "Editable field directives" / "Other directives" area). Add rows:
  - `` `@inline` `` — marks a flat block as usable nested inside a slot (in addition to top-level).
  - `` `@slot($body)` `` — a droppable region holding nested blocks; `@slot($body, ['headline','content/*'])` restricts what it accepts.

- [ ] **Step 2: Add a "Nested blocks (slots)" section** after "Loops and layout":
```markdown
## Nested blocks (slots)

A block can host other blocks. Declare a region with `@slot($body)`; its children
are stored in the block's data under that key as `[{block,data},…]` and render
recursively. Restrict what a slot accepts with a whitelist of block names and/or
`group/*` globs: `@slot($body, ['headline','content/*'])`. An unrestricted slot
accepts any inline-capable block.

A block becomes usable *inside* a slot in one of two ways:

- Put it in a **group subfolder**: `blocks/<group>/<name>.blade.php`, referenced as
  `group/name`. Group blocks are inline-only (never shown in the top-level picker).
- Or add `@inline` to a **flat** block so it works both top-level and nested.

Rules:
- A slot name must not collide with a field or loop key in the same block.
- Block refs are `name` or one `group/name` segment (lowercase slug chars).
- Nesting is capped at depth 10.
```

- [ ] **Step 3: Add to "Rules and gotchas"** a bullet:
```markdown
- **Slot folders are groups, not slot bindings.** `blocks/<group>/` organizes
  inline blocks you reference in a slot's whitelist (`group/*`). The folder name
  is a free-chosen group, independent of any slot's name.
```

- [ ] **Step 4: Commit**
```bash
git add AGENTS.md
git commit -m "docs: document nested block slots (@inline / @slot)"
```

---

## Self-Review

**Spec coverage:**
- Block roles & disk layout → Tasks 1, 6, 10. ✓
- `@inline` / `@slot` directives → Task 2. ✓
- Data model (recursive, in `data` bag) → Tasks 3, 4, 7. ✓
- Renderer recursion + depth guard → Task 3. ✓
- API (`/api/blocks` meta, namespaced `/api/block`, recursive save) → Task 5. ✓
- Slot acceptance (whitelist names + `group/*`, unrestricted = any inline) → Task 8 (editor filter), enforced by Task 2 marker. ✓
- Editor: targeting, add affordance, scoped picker, recursive serialize, options-carrier fix → Tasks 7, 8. ✓
- Recursive staleness + `bcms_dom_extract` parity → Task 4. ✓
- Validation/security (`bcms_valid_block_ref`, no traversal, depth cap) → Tasks 1, 3, 4. ✓
- Demo + tests + docs → Tasks 1-6 (tests), 6 (demo), 9 (e2e), 10 (docs). ✓
- `migrate.php` parity → **dropped**: the file is absent in this checkout (only `cms/app.php` constructs the Renderer); noted, no task needed.

**Placeholder scan:** No TBD/TODO; every code step shows complete code; commands have expected output.

**Type consistency:** `bcms_render_child`, `bcms_sanitize_blocks`, `bcms_is_block_list`, `bcms_doc_block_refs`, `bcms_block_meta`, `bcms_valid_block_ref` names used consistently across PHP tasks. JS `serializeBlock` / `openSlotPicker` / `insertBlockInto` / `activeSlot` used consistently across Tasks 7-8. `data-slot` / `data-slot-accept` marker names match between Compiler (Task 2), PHP extract (Task 4), and editor (Tasks 7-8). `BCMS_MAX_DEPTH` = 10 used in Renderer + sanitizer.
