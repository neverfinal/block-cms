<?php
// Path/slug validation, page-file resolution, per-folder ordering, and the
// nested page tree. Shared by the web app (app.php) and the migration CLI so
// these definitions live in exactly one place.

function bcms_valid_slug(string $s): bool
{
    return $s !== '' && (bool)preg_match('/^[a-z0-9-]+$/', $s);
}

// A block reference is a slug, optionally one '<group>/<name>' segment. Rules out
// '.', '..', empty segments and traversal — the same guarantees as bcms_valid_slug.
function bcms_valid_block_ref(string $r): bool
{
    return (bool)preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)?$#', $r);
}

// A component reference is 1–4 slug segments joined by '/', e.g. 'atoms/button'.
// Same guarantees as bcms_valid_slug per segment: rules out '.', '..', traversal.
function bcms_valid_component_ref(string $r): bool
{
    if ($r === '' || strlen($r) > 200) return false;
    $segs = explode('/', $r);
    if (count($segs) > 4) return false;
    foreach ($segs as $s) {
        if (!bcms_valid_slug($s)) return false;
    }
    return true;
}

// A page path is one or more slug segments joined by '/'. The empty string is
// the valid root path. Each segment must be a plain slug, which rules out '.',
// '..', empty segments and any path-traversal attempt.
function bcms_valid_path(string $p): bool
{
    if ($p === '') return true;            // root
    if (strlen($p) > 200) return false;
    $segs = explode('/', $p);
    if (count($segs) > 6) return false;    // sane depth cap
    foreach ($segs as $s) {
        if (!bcms_valid_slug($s)) return false;
    }
    return true;
}

// Resolve a (validated) page path to its on-disk file. Every page is a folder
// containing index.html; the root page is pages/index.html.
function bcms_page_file(string $base, string $path): string
{
    return $path === ''
        ? $base . '/pages/index.html'
        : $base . '/pages/' . $path . '/index.html';
}

// ---- sibling ordering (per-folder .order file: one child segment per line) --
function bcms_order_read(string $dir): array
{
    $f = $dir . '/.order';
    if (!is_file($f)) return [];
    $lines = array_map('trim', explode("\n", (string)file_get_contents($f)));
    return array_values(array_filter($lines, 'strlen'));
}

function bcms_order_write(string $dir, array $names): void
{
    if (!is_dir($dir)) return;
    file_put_contents($dir . '/.order', implode("\n", $names) . "\n");
}

function bcms_order_append(string $dir, string $name): void
{
    $order = bcms_order_read($dir);
    if (!in_array($name, $order, true)) {
        $order[] = $name;
        bcms_order_write($dir, $order);
    }
}

function bcms_order_remove(string $dir, string $name): void
{
    $order = bcms_order_read($dir);
    $order = array_values(array_filter($order, static fn($n) => $n !== $name));
    bcms_order_write($dir, $order);
}

// Sort a folder's child nodes by its .order file; entries not listed fall to
// the end in alphabetical order, so a missing/stale .order is always safe.
function bcms_order_sort(string $dir, array $nodes): array
{
    $order = bcms_order_read($dir);
    $pos = array_flip($order);
    usort($nodes, static function ($a, $b) use ($pos) {
        $ia = $pos[$a['name']] ?? PHP_INT_MAX;
        $ib = $pos[$b['name']] ?? PHP_INT_MAX;
        return $ia === $ib ? strcmp($a['name'], $b['name']) : $ia <=> $ib;
    });
    return $nodes;
}

// Build the nested page tree under pages/. A node is any directory whose name
// is a valid slug; hasPage is true when it contains index.html (folders without
// one are folder-only grouping nodes).
function bcms_page_tree(string $base): array
{
    $root = $base . '/pages';
    $build = static function (string $dir, string $prefix) use (&$build): array {
        $nodes = [];
        foreach (glob($dir . '/*', GLOB_ONLYDIR) ?: [] as $sub) {
            $name = basename($sub);
            if (!bcms_valid_slug($name)) continue;
            $path = $prefix === '' ? $name : $prefix . '/' . $name;
            $nodes[] = [
                'name'     => $name,
                'path'     => $path,
                'hasPage'  => is_file($sub . '/page.json') || is_file($sub . '/index.html'),
                'children' => $build($sub, $path),
            ];
        }
        return bcms_order_sort($dir, $nodes);
    };
    return [
        'root'     => is_file($root . '/page.json') || is_file($root . '/index.html'),
        'children' => $build($root, ''),
    ];
}
