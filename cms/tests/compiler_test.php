<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];
$c = new Compiler(sys_get_temp_dir() . '/bcms-test-cache', $base);

$out = $c->compileString("@inline\n<section data-block=\"x\">@slot(\$body)</section>");
t_ok(strpos($out, '@inline') === false, '@inline stripped');
t_contains($out, 'class="bcms-slot" data-slot="body"', 'slot marker emitted');
t_contains($out, 'bcms_render_child($__c)', 'render-child call emitted');
t_contains($out, '($body ?? [])', 'iterates the slot var with fallback');
t_ok(strpos($out, 'data-slot-accept') === false, 'no accept attr when unrestricted');

$out2 = $c->compileString("<section data-block=\"x\">@slot(\$body, ['headline', 'cards/*'])</section>");
t_contains($out2, 'data-slot-accept="headline,cards/*"', 'accept whitelist baked from literal');
t_done();
