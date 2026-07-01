<?php
require __DIR__ . '/lib.php';
t_boot(__DIR__ . '/fixtures');
$base = $GLOBALS['T_BASE'];
$c = new Compiler(sys_get_temp_dir() . '/bcms-test-cache', $base);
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
