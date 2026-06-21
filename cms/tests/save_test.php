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
