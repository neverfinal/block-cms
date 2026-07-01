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

t_done();
