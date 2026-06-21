<?php
// Included by app.php when a requested page does not exist. $BASE, $slug, and
// bcms_authed() are in scope. Shows a page list + create form to authed users
// (the rich tree lives in the editor sidebar); a plain 404 to the public.

if (!bcms_authed()) {
    echo '<!doctype html><meta charset="utf-8"><title>Not found</title>'
        . '<div style="font-family:system-ui;max-width:480px;margin:4rem auto">'
        . '<h1>404</h1><p>No page at <code>/' . e($slug) . '</code>.</p>'
        . '<p><a href="/login?return=' . rawurlencode('/' . $slug) . '">Log in to create it</a></p>'
        . '</div>';
    return;
}

// Flatten the tree into indented links so the fallback still lists every page.
$flatten = static function (array $nodes, int $depth, callable $self): string {
    $out = '';
    foreach ($nodes as $n) {
        $pad = str_repeat('&nbsp;&nbsp;&nbsp;', $depth);
        if ($n['hasPage']) {
            $out .= '<li>' . $pad . '<a href="/' . e($n['path']) . '">' . e($n['name']) . '</a> '
                . '<a href="/' . e($n['path']) . '?edit=1" style="color:#2563eb">edit</a></li>';
        } else {
            $out .= '<li>' . $pad . '<span style="opacity:.6">' . e($n['name']) . '/</span></li>';
        }
        if (!empty($n['children'])) $out .= $self($n['children'], $depth + 1, $self);
    }
    return $out;
};

$tree = bcms_page_tree($BASE);
$items = '';
if ($tree['root']) {
    $items .= '<li><a href="/">Home</a> <a href="/?edit=1" style="color:#2563eb">edit</a></li>';
}
$items .= $flatten($tree['children'], 0, $flatten);
$items = $items ?: '<li><em>No pages yet.</em></li>';

echo '<!doctype html><meta charset="utf-8"><title>block-cms admin</title>'
    . '<div style="font-family:system-ui;max-width:560px;margin:3rem auto">'
    . '<h1>block-cms</h1>'
    . '<p><a href="/logout">log out</a></p>'
    . '<h2>Pages</h2><ul>' . $items . '</ul>'
    . '<h2>Create a page</h2>'
    . '<form id="newpage"><input name="slug" placeholder="path/like-this" value="' . e($slug) . '" '
    . 'pattern="[a-z0-9-]+(/[a-z0-9-]+)*" required style="padding:.5rem;min-width:18rem"> '
    . '<button style="padding:.5rem 1rem">Create</button></form>'
    . '<p style="opacity:.6;font-size:.85rem">Slashes create nested pages, e.g. <code>about/team</code>.</p>'
    . '<script>document.getElementById("newpage").addEventListener("submit",async e=>{'
    . 'e.preventDefault();const fd=new FormData(e.target);'
    . 'const r=await fetch("/api/page",{method:"POST",body:fd});'
    . 'const j=await r.json();if(j.url)location.href=j.url;else alert(j.error||"error");});</script>'
    . '</div>';
