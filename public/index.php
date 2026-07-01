<?php
declare(strict_types=1);

// Front controller. The CMS engine lives in cms/; authored user content
// (blocks, layouts, components, pages) lives in site/, with config.php at the
// project root and uploaded media under public/media.

// Built-in server: serve existing static files (assets/*, media/*, …)
// directly so they don't route through PHP.
if (php_sapi_name() === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
    if ($reqPath !== '/' && is_file(__DIR__ . $reqPath)) {
        return false;
    }
}

require dirname(__DIR__) . '/cms/app.php';
