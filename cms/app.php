<?php
declare(strict_types=1);

// CMS application, included by public/index.php (the front controller).
// $CMS    = this engine folder (cms/): engine, editor source, compiled cache.
// $ROOT   = project root: holds config.php plus the site/ and public/ folders.
// $BASE   = site/: all authored user-land (blocks, layouts, components, pages).
// $MEDIA  = public/media: web-served uploads, the only user dir under the web root.
$CMS   = __DIR__;
$ROOT  = dirname(__DIR__);
$BASE  = $ROOT . '/site';   // all user-land templates + pages resolve against site/
$MEDIA = $ROOT . '/public/media';

$config = require $ROOT . '/config.php';
require $CMS . '/engine/helpers.php';
require $CMS . '/engine/paths.php';   // path/slug/order helpers + page tree (shared with CLI)
require $CMS . '/engine/Compiler.php';
require $CMS . '/engine/Renderer.php';
require $CMS . '/engine/page.php';

session_name($config['session_name'] ?? 'bcms');
session_start();

$compiler = new Compiler($CMS . '/cache', $BASE);
$renderer = new Renderer($compiler, $BASE);

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$path   = '/' . trim(rawurldecode($uri), '/');
$method = $_SERVER['REQUEST_METHOD'];

function bcms_authed(): bool
{
    return !empty($_SESSION['bcms_auth']);
}

// Only allow same-site relative redirect targets.
function bcms_valid_redirect(string $t): bool
{
    return $t !== '' && $t[0] === '/' && !str_starts_with($t, '//');
}

function bcms_require_auth(bool $api = false): void
{
    if (!bcms_authed()) {
        if ($api) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'unauthorized']);
        } else {
            $ret = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login?return=' . rawurlencode($ret));
        }
        exit;
    }
}

function bcms_json($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function bcms_login_page(string $return = '/', string $error = ''): string
{
    $r = e($return);
    $err = $error ? '<p style="color:#b91c1c">' . e($error) . '</p>' : '';
    return '<!doctype html><meta charset="utf-8"><title>Login</title>'
        . '<div style="font-family:system-ui;max-width:320px;margin:4rem auto">'
        . '<h1>Edit login</h1>' . $err
        . '<form method="post" action="/login">'
        . '<input type="hidden" name="return" value="' . $r . '">'
        . '<input type="password" name="password" placeholder="Password" autofocus '
        . 'style="width:100%;padding:.6rem;font-size:1rem">'
        . '<button style="margin-top:.6rem;padding:.6rem 1rem">Unlock</button>'
        . '</form></div>';
}

function bcms_inject_editor(string $html, array $pageCtx = []): string
{
    // The editor injects all of its own UI inside the <bcms-editor> shadow root,
    // including its stylesheet — so no editor CSS is added to the page itself.
    // BCMS_PAGE carries the bits the editor can't read off the rendered DOM
    // (the layout name) plus the title/meta the SEO dialog edits.
    $ctx  = json_encode($pageCtx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $head = '<script id="bcms-flag">window.BCMS_EDIT=true;window.BCMS_PAGE='
        . ($ctx === false ? '{}' : $ctx) . ';</script>';
    $foot = '<script id="bcms-js" src="/assets/editor.js" defer></script>';

    if (stripos($html, '</head>') !== false) {
        $html = preg_replace('/<\/head>/i', $head . '</head>', $html, 1);
    } else {
        $html = $head . $html;
    }
    if (stripos($html, '</body>') !== false) {
        $html = preg_replace('/<\/body>/i', $foot . '</body>', $html, 1);
    } else {
        $html .= $foot;
    }
    return $html;
}

// ---------------------------------------------------------------- Auth routes
if ($path === '/login') {
    $return = $_REQUEST['return'] ?? '/';
    if ($method === 'POST') {
        $pw = (string)($_POST['password'] ?? '');
        if (hash_equals((string)$config['edit_password'], $pw)) {
            $_SESSION['bcms_auth'] = true;
            header('Location: ' . (bcms_valid_redirect($return) ? $return : '/'));
            exit;
        }
        echo bcms_login_page($return, 'Wrong password');
        exit;
    }
    echo bcms_login_page($return);
    exit;
}

if ($path === '/logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: /');
    exit;
}

// ---------------------------------------------------------------- API routes
if (str_starts_with($path, '/api/')) {
    bcms_require_auth(true);
    require $CMS . '/engine/api.php'; // handlers exit on match
    bcms_json(['error' => 'not found'], 404);
}

// --------------------------------------------------------------- Page serving
// Pages are stored as folders: '/a/b' -> pages/a/b/index.html, '/' -> pages/index.html.
$slug = $path === '/' ? '' : trim($path, '/');   // '' = root; used by admin.php + editor
if (!bcms_valid_path($slug)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$editing = isset($_GET['edit']);
if ($editing) {
    bcms_require_auth(false);
}

$doc = bcms_load_doc($BASE, $slug);

if ($doc !== null) {
    // Data-driven page: render from data; keep the index.html cache fresh.
    if (!$editing && !bcms_doc_html_stale($BASE, $slug, $doc)) {
        $clean = (string)file_get_contents(bcms_page_file($BASE, $slug));
    } else {
        $clean = bcms_render_doc($renderer, $BASE, $doc);
        bcms_write_cache($BASE, $slug, $clean);
    }
    $meta = (object)(is_array($doc['meta'] ?? null) ? $doc['meta'] : []);
    $out  = $editing
        ? bcms_inject_editor($clean, ['layout' => $doc['layout'] ?? 'default', 'title' => $doc['title'] ?? '', 'meta' => $meta])
        : $clean;
    header('Content-Type: text/html; charset=utf-8');
    echo $out;
    exit;
}

// Legacy page (only index.html, not yet migrated): serve as-is. Editing still
// works — the editor serializes its markers to data on first save.
$pageFile = bcms_page_file($BASE, $slug);
if (file_exists($pageFile)) {
    $html = (string)file_get_contents($pageFile);
    if ($editing) {
        $html = bcms_inject_editor($html, ['layout' => 'default', 'title' => '', 'meta' => (object)[]]);
    }
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}

http_response_code(bcms_authed() ? 200 : 404);
require $CMS . '/engine/admin.php'; // renders admin/create UI
exit;
