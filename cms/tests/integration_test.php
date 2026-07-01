<?php
require __DIR__ . '/lib.php';
t_boot(dirname(__DIR__, 2) . '/site');   // authored user-land: site/blocks + site/layouts
$base = $GLOBALS['T_BASE'];
$c = new Compiler(sys_get_temp_dir() . '/bcms-int-cache', $base);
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
