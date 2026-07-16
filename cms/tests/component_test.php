<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];

// --- ref validation & resolution ---
t_ok(bcms_valid_component_ref('atoms/button'), 'two-segment component ref valid');
t_ok(bcms_valid_component_ref('button'), 'single-segment component ref valid');
t_ok(!bcms_valid_component_ref('../secret'), 'traversal rejected');
t_ok(!bcms_valid_component_ref('Atoms/Button'), 'uppercase rejected');
t_ok(!bcms_valid_component_ref(''), 'empty rejected');
t_eq(bcms_component_file('/x', 'atoms/button'), '/x/components/atoms/button.blade.php', 'file path resolves');

// --- per-page style-once registry ---
bcms_style_reset();
t_ok(bcms_style_once('atoms/button') === true,  'first sighting emits');
t_ok(bcms_style_once('atoms/button') === false, 'second sighting suppressed');
t_ok(bcms_style_once('atoms/badge') === true,   'different ref emits independently');
bcms_style_reset();
t_ok(bcms_style_once('atoms/button') === true,  'reset re-arms the registry');

// --- prop parsing ---
$p = bcms_parse_props("['label' => \$cta_text, 'url' => \$item['url']]");
t_eq($p, ['label' => '$cta_text', 'url' => "\$item['url']"], 'props parse to key => caller-expr (brackets in value preserved)');

// --- expansion: keying derives from caller props ---
$expand = static fn($ref, $style) => '';  // drop styles for markup assertions
$src = "<section data-block=\"promo\">@component('atoms/button', ['label' => \$a_text, 'url' => \$a_url])</section>";
$out = bcms_expand_components($base, $src, $expand);
t_contains($out, '@link($a_text, $a_url)', 'prop vars substituted with caller expressions');
t_ok(strpos($out, '$label') === false, 'component-local prop var fully replaced');

// --- expansion is recursive (component includes component) ---
$nested = bcms_expand_components($base, "@component('molecules/tagged', ['tag' => \$topic])", $expand);
t_contains($nested, '{{ $topic }}', 'nested component expanded and prop threaded through');
t_contains($nested, 'class="bc-badge"', 'inner component markup present');

// --- cycle terminates at the depth cap (no hang) ---
$cyc = bcms_expand_components($base, "@component('atoms/loopy', ['x' => \$y])", $expand);
t_ok(is_string($cyc), 'self-including component terminates and returns a string');

// --- unknown ref / invalid ref emit nothing ---
t_eq(trim(bcms_expand_components($base, "@component('atoms/nope', [])", $expand)), '', 'missing component emits nothing');

// --- compiler wires expansion + style guard + round-trip keying ---
$c = new Compiler(sys_get_temp_dir() . '/bcms-comp-cache', $base);
$compiled = $c->compileString((string)file_get_contents(bcms_block_file($base, 'promo')));
t_contains($compiled, "bcms_style_once('atoms/button')", 'component style hoisted behind once-guard');
t_contains($compiled, 'data-field="a_url"', 'first button link keys to caller a_url');
t_contains($compiled, 'data-text-field="a_text"', 'first button link text keys to caller a_text');
t_contains($compiled, 'data-field="b_url"', 'second button link keys to caller b_url (no collision)');

// --- staleness: a compiled block is stale after its component changes ---
$cacheDir = sys_get_temp_dir() . '/bcms-stale-' . getmypid();
@array_map('unlink', glob($cacheDir . '/*.php') ?: []);
$c2 = new Compiler($cacheDir, $base);
$promoFile = bcms_block_file($base, 'promo');
$btnFile   = bcms_component_file($base, 'atoms/button');
$compiledPath = $c2->compile($promoFile);                 // compiles fresh
touch($compiledPath, time() - 10);                        // pretend compiled 10s ago
touch($btnFile, time());                                  // component edited "now"
clearstatcache();
$c2->compile($promoFile);                                 // should recompile
t_ok(filemtime($compiledPath) > time() - 5, 'block recompiles after its component changes');

// --- staleness: page.json cache stale when a used component changes ---
t_ok(function_exists('bcms_block_component_refs'), 'component-ref walker exists');
$refs = bcms_block_component_refs($base, $promoFile);
t_ok(in_array($btnFile, $refs, true), 'promo block reports atoms/button as a component dep');

// The dep walk must ignore an example @component written in a doc comment — a
// real render never sees it, so it must not invalidate this block and its pages.
$cmtDir = sys_get_temp_dir() . '/bcms-cmt-' . getmypid();
@mkdir($cmtDir . '/blocks', 0777, true);
@mkdir($cmtDir . '/components/atoms', 0777, true);
file_put_contents($cmtDir . '/components/atoms/real.blade.php', '<i>{{ $r }}</i>');
file_put_contents($cmtDir . '/components/atoms/mentioned.blade.php', '<b>{{ $m }}</b>');
file_put_contents($cmtDir . '/blocks/doc.blade.php',
    "{{-- see also @component('atoms/mentioned', ['m' => \$x]) --}}"
    . "<section data-block=\"doc\">@component('atoms/real', ['r' => \$y])</section>");
$docRefs = bcms_block_component_refs($cmtDir, $cmtDir . '/blocks/doc.blade.php');
t_ok(in_array($cmtDir . '/components/atoms/real.blade.php', $docRefs, true), 'real include is a dep');
t_ok(!in_array($cmtDir . '/components/atoms/mentioned.blade.php', $docRefs, true),
    'component named only in a doc comment is NOT a dep (no false invalidation)');

// --- staleness: a LAYOUT's components must invalidate the cached index.html ---
// The Compiler expands @component in a layout exactly as in a block, so a layout
// component edit has to re-render pages the same way a block component edit does.
$lb = sys_get_temp_dir() . '/bcms-layoutdep-' . getmypid();
@mkdir($lb . '/layouts', 0777, true);
@mkdir($lb . '/components/atoms', 0777, true);
@mkdir($lb . '/pages', 0777, true);
$markFile = $lb . '/components/atoms/mark.blade.php';
file_put_contents($lb . '/layouts/default.blade.php',
    "<html><body>@component('atoms/mark', ['m' => \$title])<div data-bcms-content>{!! \$content !!}</div></body></html>");
file_put_contents($markFile, '<span>{{ $m }}</span>');
file_put_contents($lb . '/pages/page.json', '{"layout":"default","title":"X","meta":[],"blocks":[]}');
file_put_contents($lb . '/pages/index.html', '<html>cached</html>');
$pageDoc = ['layout' => 'default', 'title' => 'X', 'meta' => [], 'blocks' => []];

// Everything older than the cache -> fresh.
$now = time();
touch($lb . '/pages/page.json', $now - 100);
touch($lb . '/layouts/default.blade.php', $now - 100);
touch($markFile, $now - 100);
touch($lb . '/pages/index.html', $now - 50);
clearstatcache();
t_ok(bcms_doc_html_stale($lb, '', $pageDoc) === false, 'cache fresh when layout + its component predate it');

// Touch only the layout's component -> must go stale.
touch($markFile, $now);
clearstatcache();
t_ok(bcms_doc_html_stale($lb, '', $pageDoc) === true,
    "editing a component used by the LAYOUT marks the page cache stale");

// --- shipped cta block renders its button once, keyed for round-trip ---
$root = dirname(__DIR__, 2) . '/site';   // authored templates live under site/
$rc = new Compiler(sys_get_temp_dir() . '/bcms-cta-cache', $root);
$rr = new Renderer($rc, $root);
bcms_style_once('atoms/button');  // pre-dirty: bcms_render_doc must reset the registry itself
$doc = ['layout'=>'default','title'=>'X','meta'=>[], 'blocks'=>[
    ['block'=>'cta','data'=>['heading'=>'Go','cta_text'=>'Start','cta_url'=>'/x']],
    ['block'=>'cta','data'=>['heading'=>'Go2','cta_text'=>'Again','cta_url'=>'/y']],
]];
$html = bcms_render_doc($rr, $root, $doc);
t_contains($html, 'Start', 'first cta button text rendered');
t_contains($html, 'Again', 'second cta button text rendered');
t_eq(substr_count($html, 'class="bc-btn"'), 2, 'each cta instance renders its own button markup');
// Count the base rule (`.bc-btn > a {`) rather than the bare selector, so the
// assertion stays robust as the atom gains :hover / :focus-visible rules that
// reuse the selector. One occurrence == the component's <style> emitted once.
t_eq(substr_count($html, '.bc-btn > a {'), 1, 'button style emitted once per page even though registry was pre-dirtied (proves bcms_render_doc resets)');

// I1: a styled component inside an EMPTY @foreach must not emit its style inside
// the inert <template> skeleton, and must not consume the once-token for later uses.
bcms_style_reset();
$lc = new Compiler(sys_get_temp_dir() . '/bcms-loop-cache', $base);
$lr = new Renderer($lc, $base);
$emptyHtml = $lr->render(bcms_block_file($base, 'looped-badge'), ['items' => []]);
t_eq(substr_count($emptyHtml, '.bc-badge'), 0, 'empty loop emits no component style (skeleton suppressed, not inside <template>)');
// same page render (no reset between): a real, non-loop use of the same component still emits its style
$userHtml = $lr->render(bcms_block_file($base, 'badge-user'), ['t' => 'Hi']);
t_ok(strpos($userHtml, '.bc-badge') !== false, 'later real use still emits style (empty loop did not consume the once-token)');
// non-empty loop: style still emitted exactly once, and NOT only inside <template>
bcms_style_reset();
$fullHtml = $lr->render(bcms_block_file($base, 'looped-badge'), ['items' => [['label' => 'A'], ['label' => 'B']]]);
t_eq(substr_count($fullHtml, '.bc-badge'), 1, 'non-empty loop emits component style exactly once');
$beforeTemplate = explode('<template', $fullHtml)[0];
t_ok(strpos($beforeTemplate, '.bc-badge') !== false, 'the emitted style is in a real .bcms-item, not only in the <template> skeleton');

t_done();
