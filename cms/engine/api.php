<?php
// Included by index.php for /api/* after auth. $BASE, $renderer, $path, $method
// are in scope. Each handler exits; falling through returns 404 (handled by caller).

// GET /api/blocks — list available block templates.
if ($path === '/api/blocks' && $method === 'GET') {
    $blocks = [];
    foreach (bcms_block_names($BASE) as $name) {
        $blocks[] = ['name' => $name, 'label' => ucwords(str_replace('-', ' ', $name))];
    }
    bcms_json($blocks);
}

// GET /api/block?name=hero — render a fresh default instance.
if ($path === '/api/block' && $method === 'GET') {
    $name = (string)($_GET['name'] ?? '');
    if (!bcms_valid_slug($name)) {
        bcms_json(['error' => 'bad name'], 400);
    }
    $file = bcms_block_file($BASE, $name);
    if (!file_exists($file)) {
        bcms_json(['error' => 'not found'], 404);
    }
    bcms_json(['html' => $renderer->render($file, null)]);
}

// GET /api/pages — the nested page tree for the editor sidebar.
if ($path === '/api/pages' && $method === 'GET') {
    bcms_json(bcms_page_tree($BASE));
}

// POST /api/save?slug=about/team — store the page content as data (JSON body):
// { layout, title, meta, blocks:[{block,data}] }. The derived index.html cache is
// rewritten best-effort. save never creates a page's folder.
if ($path === '/api/save' && $method === 'POST') {
    $slug = trim((string)($_GET['slug'] ?? ''), '/');   // '' = root
    if (!bcms_valid_path($slug)) {
        bcms_json(['error' => 'bad slug'], 400);
    }
    if (!is_dir(dirname(bcms_page_file($BASE, $slug)))) {
        bcms_json(['error' => 'no such page'], 404);
    }
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in) || !isset($in['blocks']) || !is_array($in['blocks'])) {
        bcms_json(['error' => 'bad body'], 400);
    }

    $layout = (string)($in['layout'] ?? 'default');
    if (!bcms_valid_slug($layout) || !is_file(bcms_layout_file($BASE, $layout))) {
        bcms_json(['error' => 'bad layout'], 400);
    }

    $blocks = [];
    foreach ($in['blocks'] as $b) {
        $name = is_array($b) ? (string)($b['block'] ?? '') : '';
        if (!bcms_valid_slug($name) || !is_file(bcms_block_file($BASE, $name))) {
            bcms_json(['error' => 'bad block: ' . $name], 400);
        }
        $blocks[] = ['block' => $name, 'data' => (isset($b['data']) && is_array($b['data'])) ? $b['data'] : []];
    }

    $meta = [];
    if (isset($in['meta']) && is_array($in['meta'])) {
        foreach ($in['meta'] as $k => $v) {
            if (is_string($k) && is_scalar($v)) $meta[$k] = (string)$v;
        }
    }

    $doc = [
        'layout' => $layout,
        'title'  => (string)($in['title'] ?? 'Untitled'),
        'meta'   => $meta,
        'blocks' => $blocks,
    ];
    if (!bcms_save_doc($BASE, $slug, $doc)) {
        bcms_json(['error' => 'save failed'], 500);
    }
    bcms_write_cache($BASE, $slug, bcms_render_doc($renderer, $BASE, $doc));
    bcms_json(['ok' => true]);
}

// POST /api/upload — store an uploaded file under media/, return its URL.
if ($path === '/api/upload' && $method === 'POST') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        bcms_json(['error' => 'no file'], 400);
    }
    $f       = $_FILES['file'];
    $ext     = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        bcms_json(['error' => 'type not allowed'], 400);
    }
    if ($f['size'] > 15 * 1024 * 1024) {
        bcms_json(['error' => 'too large'], 400);
    }
    $base  = preg_replace('/[^a-z0-9.-]+/', '-', strtolower(pathinfo($f['name'], PATHINFO_FILENAME)));
    $base  = trim($base, '-') ?: 'file';
    $fname = $base . '-' . substr(md5_file($f['tmp_name']), 0, 8) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $BASE . '/media/' . $fname)) {
        bcms_json(['error' => 'save failed'], 500);
    }
    bcms_json(['url' => '/media/' . $fname]);
}

// POST /api/page — create a new (possibly nested) page as an empty data document.
if ($path === '/api/page' && $method === 'POST') {
    $slug   = trim((string)($_POST['slug'] ?? ''), '/');
    $layout = (string)($_POST['layout'] ?? 'default');
    if ($slug === '' || !bcms_valid_path($slug) || !bcms_valid_slug($layout)) {
        bcms_json(['error' => 'bad input'], 400);   // '' (root) is never created here
    }
    if (bcms_is_page($BASE, $slug)) {
        bcms_json(['error' => 'exists'], 409);
    }
    if (!is_file(bcms_layout_file($BASE, $layout))) {
        bcms_json(['error' => 'no layout'], 400);
    }
    $dir = dirname(bcms_page_file($BASE, $slug));
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        bcms_json(['error' => 'mkdir failed'], 500);
    }
    $doc = ['layout' => $layout, 'title' => basename($slug), 'meta' => [], 'blocks' => []];
    if (!bcms_save_doc($BASE, $slug, $doc)) {
        bcms_json(['error' => 'save failed'], 500);
    }
    bcms_write_cache($BASE, $slug, bcms_render_doc($renderer, $BASE, $doc));
    bcms_order_append(dirname($dir), basename($dir));   // record under its parent
    bcms_json(['url' => '/' . $slug . '?edit=1']);
}

// POST /api/page/delete — remove a page. If its folder has no child pages the
// folder is pruned; otherwise the page becomes a folder-only node (children kept).
if ($path === '/api/page/delete' && $method === 'POST') {
    $slug = trim((string)($_POST['slug'] ?? ''), '/');
    if ($slug === '' || !bcms_valid_path($slug)) {
        bcms_json(['error' => 'bad input'], 400);   // root cannot be deleted
    }
    if (!bcms_is_page($BASE, $slug)) {
        bcms_json(['error' => 'not found'], 404);
    }
    $dir = dirname(bcms_page_file($BASE, $slug));
    @unlink(bcms_page_doc_file($BASE, $slug));   // canonical data
    @unlink(bcms_page_file($BASE, $slug));       // derived cache
    $hasChildren = (bool)(glob($dir . '/*', GLOB_ONLYDIR) ?: []);
    if (!$hasChildren) {
        @unlink($dir . '/.order');
        @rmdir($dir);
        bcms_order_remove(dirname($dir), basename($dir));
    }
    bcms_json(['ok' => true, 'prunedFolder' => !$hasChildren]);
}

// POST /api/page/move — rename / re-parent a page by moving its folder.
if ($path === '/api/page/move' && $method === 'POST') {
    $from = trim((string)($_POST['from'] ?? ''), '/');
    $to   = trim((string)($_POST['to'] ?? ''), '/');
    if ($from === '' || $to === '' || !bcms_valid_path($from) || !bcms_valid_path($to)) {
        bcms_json(['error' => 'bad input'], 400);   // root is immovable
    }
    if ($from === $to) {
        bcms_json(['ok' => true, 'url' => '/' . $to . '?edit=1']);
    }
    if (str_starts_with($to . '/', $from . '/')) {
        bcms_json(['error' => 'cannot move into its own subtree'], 400);
    }
    $fromDir = $BASE . '/pages/' . $from;
    $toDir   = $BASE . '/pages/' . $to;
    if (!is_dir($fromDir)) {
        bcms_json(['error' => 'not found'], 404);
    }
    if (file_exists($toDir)) {
        bcms_json(['error' => 'target exists'], 409);
    }
    $parent = dirname($toDir);
    if (!is_dir($parent) && !mkdir($parent, 0775, true) && !is_dir($parent)) {
        bcms_json(['error' => 'mkdir failed'], 500);
    }
    if (!rename($fromDir, $toDir)) {
        bcms_json(['error' => 'move failed'], 500);
    }
    bcms_order_remove(dirname($fromDir), basename($fromDir));
    bcms_order_append(dirname($toDir), basename($toDir));
    bcms_json(['ok' => true, 'url' => '/' . $to . '?edit=1']);
}

// POST /api/page/order — set the sibling order under a folder (parent='' = root).
if ($path === '/api/page/order' && $method === 'POST') {
    $parent = trim((string)($_POST['parent'] ?? ''), '/');
    if ($parent !== '' && !bcms_valid_path($parent)) {
        bcms_json(['error' => 'bad input'], 400);
    }
    $names = array_values(array_filter(
        array_map('trim', preg_split('/[\n,]/', (string)($_POST['order'] ?? '')) ?: []),
        static fn($n) => $n !== '' && bcms_valid_slug($n)
    ));
    $dir = $parent === '' ? $BASE . '/pages' : $BASE . '/pages/' . $parent;
    if (!is_dir($dir)) {
        bcms_json(['error' => 'not found'], 404);
    }
    bcms_order_write($dir, $names);
    bcms_json(['ok' => true]);
}
