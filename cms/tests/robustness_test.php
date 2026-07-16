<?php
require __DIR__ . '/lib.php';
t_boot(dirname(__DIR__, 2) . '/site');   // authored user-land: real blocks + default layout under site/
require_once __DIR__ . '/../engine/lint.php';
$base = $GLOBALS['T_BASE'];

// ---------------------------------------------------------------------------
// 1. Renderer renders any valid block ref the sanitizer accepts.
// bcms_sanitize_blocks (save path) keeps a top-level group block; the renderer
// must render it too, or the saved block silently never appears.
// ---------------------------------------------------------------------------
$c = new Compiler(sys_get_temp_dir() . '/bcms-rob-cache', $base);
$r = new Renderer($c, $base);
$doc = ['layout' => 'default', 'title' => 'X', 'meta' => [], 'blocks' => [
    ['block' => 'content/headline', 'data' => ['text' => 'Toplevel group block']],
]];
$html = bcms_render_doc($r, $base, $doc);
t_contains($html, 'Toplevel group block', 'top-level group block renders (no silent drop vs. sanitizer)');

// ---------------------------------------------------------------------------
// 2. Save keeps a one-level backup of the previous page.json so a bad save is
// recoverable. First save makes no backup; overwriting one does.
// ---------------------------------------------------------------------------
$tmp = sys_get_temp_dir() . '/bcms-rob-' . getmypid();
@mkdir($tmp . '/pages/about', 0775, true);
$docFile = bcms_page_doc_file($tmp, 'about');
$bak     = $docFile . '.bak';
@unlink($docFile); @unlink($bak);

t_ok(bcms_save_doc($tmp, 'about', ['layout' => 'default', 'title' => 'v1', 'meta' => [], 'blocks' => []]), 'first save ok');
t_ok(!is_file($bak), 'no backup on first save (nothing to preserve)');

t_ok(bcms_save_doc($tmp, 'about', ['layout' => 'default', 'title' => 'v2', 'meta' => [], 'blocks' => []]), 'second save ok');
t_ok(is_file($bak), 'backup created when overwriting an existing page');
t_eq((json_decode((string)file_get_contents($bak), true)['title'] ?? null), 'v1', 'backup holds the previous version');
t_eq((json_decode((string)file_get_contents($docFile), true)['title'] ?? null), 'v2', 'current holds the latest version');
t_eq(glob($tmp . '/pages/about/*.tmp'), [], 'no leftover .tmp after save');

@unlink($docFile); @unlink($bak);
@rmdir($tmp . '/pages/about'); @rmdir($tmp . '/pages'); @rmdir($tmp);

// ---------------------------------------------------------------------------
// 3. Block linter surfaces silent data-loss authoring mistakes.
// ---------------------------------------------------------------------------

// Clean block: no warnings.
t_eq(bcms_lint_block_source('@defaults([\'text\'=>\'A headline\'])' . "\n"
    . '<h2 data-block="headline">{{ $text }}</h2>'), [], 'clean block lints clean');

// Duplicate field key at block level -> they clobber on save.
$w = bcms_lint_block_source('<div data-block="d">{{ $title }} <span>{{ $title }}</span></div>');
t_ok(count(array_filter($w, fn($s) => str_contains($s, 'duplicate') && str_contains($s, 'title'))) > 0,
    'duplicate field key flagged');

// Two fields with the same key but in different loops are fine (separate scopes).
$ok = bcms_lint_block_source('<div data-block="d">'
    . '@foreach ($a as $i){{ $i[\'label\'] }}@endforeach'
    . '@foreach ($b as $j){{ $j[\'label\'] }}@endforeach</div>');
t_eq(array_filter($ok, fn($s) => str_contains($s, 'duplicate')), [], 'same key in different loops is not a duplicate');

// Option key colliding with a field key -> option value overwrites content.
$w = bcms_lint_block_source('@options([[\'key\'=>\'title\',\'type\'=>\'text\',\'default\'=>\'\']])' . "\n"
    . '<div data-block="d">{{ $title }}</div>');
t_ok(count(array_filter($w, fn($s) => str_contains($s, 'option') && str_contains($s, 'title'))) > 0,
    'option/field key collision flagged');

// Editable interpolation with no $variable -> un-keyable field.
$w = bcms_lint_block_source('<div data-block="d">{{ strtoupper(date(\'Y\')) }}</div>');
t_ok(count(array_filter($w, fn($s) => str_contains($s, 'no $variable'))) > 0,
    'non-variable editable interpolation flagged');

// Component expansion in lint: two includes of one component with DISTINCT prop
// keys must lint clean; identical keys must flag a duplicate.
$fx = __DIR__ . '/fixtures';
$clean = bcms_lint_block_source((string)file_get_contents(bcms_block_file($fx, 'promo')), $fx);
t_eq(array_filter($clean, fn($s) => str_contains($s, 'duplicate')), [], 'promo (distinct button keys) lints clean');

$dupSrc = '<section data-block="d">'
    . "@component('atoms/button', ['label' => \$cta, 'url' => \$link])"
    . "@component('atoms/button', ['label' => \$cta, 'url' => \$link])</section>";
$w = bcms_lint_block_source($dupSrc, $fx);
t_ok(count(array_filter($w, fn($s) => str_contains($s, 'duplicate'))) > 0,
    'two component includes sharing a field key are flagged as a duplicate');

// An omitted prop is not inert: the component's bare $var splices into the caller
// and compiles into a phantom editable field on the block, undefined at render.
// Components have no @defaults, so nothing fills it in — lint is the only guard.
$missSrc = "<section data-block=\"d\">@component('atoms/button', ['label' => \$only_text])</section>";
$w = bcms_lint_block_source($missSrc, $fx);
t_ok(count(array_filter($w, fn($s) => str_contains($s, "does not pass prop 'url'"))) > 0,
    "component include omitting a prop the component reads is flagged");
// Prove the warning describes a real defect: the leftover $url does become a field.
$missCompiled = (new Compiler(sys_get_temp_dir() . '/bcms-miss-cache', $fx))->compileString($missSrc);
t_contains($missCompiled, 'data-field="url"', 'omitted prop really does compile into a phantom field (what the warning predicts)');

$fullSrc = "<section data-block=\"d\">@component('atoms/button', ['label' => \$t, 'url' => \$u])</section>";
t_eq(array_filter(bcms_lint_block_source($fullSrc, $fx), fn($s) => str_contains($s, 'does not pass prop')), [],
    'include passing every prop lints clean');

// A component's own @foreach binds its item var locally — not a required prop.
$loopSrc = "<section data-block=\"d\">@component('molecules/taglist', ['tags' => \$topics])</section>";
t_eq(array_filter(bcms_lint_block_source($loopSrc, $fx), fn($s) => str_contains($s, 'does not pass prop')), [],
    'loop-bound var inside a component is not mistaken for a missing prop');

// An unknown ref expands to '' — the include vanishes silently, so warn.
$badSrc = "<section data-block=\"d\">@component('atoms/nope', ['a' => \$b])</section>";
t_ok(count(array_filter(bcms_lint_block_source($badSrc, $fx), fn($s) => str_contains($s, 'no such component'))) > 0,
    'unknown component ref is flagged');

// An example include written in a doc comment is not a real include.
$cmtSrc = "{{-- e.g. @component('atoms/button', ['label' => \$x]) --}}<section data-block=\"d\">{{ \$h }}</section>";
t_eq(bcms_lint_block_source($cmtSrc, $fx), [], 'example @component in a doc comment is not linted as a real include');

// ---------------------------------------------------------------------------
// 4. Every shipped block in this project lints clean (handoff regression guard:
// if an agent later introduces a clobbering edit, this fails loudly).
// ---------------------------------------------------------------------------
foreach (bcms_block_names($base) as $name) {
    $warnings = bcms_lint_block_source((string)file_get_contents(bcms_block_file($base, $name)), $base);
    t_ok($warnings === [], "shipped block '$name' lints clean" . ($warnings ? ' — ' . implode('; ', $warnings) : ''));
}

t_done();
