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
