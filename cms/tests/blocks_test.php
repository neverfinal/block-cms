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
