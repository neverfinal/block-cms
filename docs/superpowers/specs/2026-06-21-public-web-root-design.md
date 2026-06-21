# Design: `public/` web root for block-cms

**Date:** 2026-06-21
**Status:** Approved (design)

## Problem

The project root is currently the web server's document root. That exposes
files that should never be reachable over HTTP:

- `config.php` — contains the edit password.
- `pages/**/page.json` — raw page data (served verbatim by Apache's
  `RewriteCond %{REQUEST_FILENAME} -f` rule, since `.json` is a static file).
- `blocks/`, `layouts/` — Blade template source.
- `cms/` — the engine source, tests, and `node_modules`.

## Goal

Introduce a `public/` directory and make it the only web-exposed location.
After the change, the document root points at `public/`, so only the front
controller, uploaded media, and the built editor assets are reachable. All
application code and content data stay outside the web root.

## Target layout

```
public/                 <- DocumentRoot (the ONLY web-exposed dir)
  index.php             <- front controller (moved from project root)
  .htaccess             <- rewrite-to-index rules (moved from root)
  media/                <- uploads (moved from /media)
  assets/               <- built editor.js + editor.css (moved from cms/assets)
blocks/  layouts/  pages/  config.php      <- private, stay at the project root
cms/
  app.php  engine/  cache/  editor-src/  package.json  node_modules/  tests/
```

## Decisions

- **Editor assets**: move the built `editor.js`/`editor.css` into
  `public/assets/`, point the esbuild output there, and update the two
  references. `public/` holds all web-served static files; no PHP indirection
  or symlinks.
- **Root protection**: rely on `public/.htaccess` plus DocumentRoot = `public/`.
  No belt-and-suspenders root deny-all `.htaccess`.

## Changes by file

1. **`public/index.php`** (moved from `/index.php`)
   - Front controller. The `require` target becomes
     `dirname(__DIR__) . '/cms/app.php'` (cms is now a sibling of public).
   - The `cli-server` static-file passthrough (`is_file(__DIR__ . $reqPath)`)
     now resolves under `public/`, so `/media/*` and `/assets/*` are served
     directly during local development.

2. **`cms/app.php`**
   - `$CMS = __DIR__` (cms/) and `$ROOT = dirname(__DIR__)` (project root) are
     unchanged, so `blocks/`, `layouts/`, `pages/`, and `config.php` resolve
     exactly as before.
   - Add `$MEDIA = $ROOT . '/public/media'`.
   - Change the injected editor `<script src>` from `/cms/assets/editor.js`
     to `/assets/editor.js`.
   - Update the header comment that describes the root-as-web-root layout.

3. **`cms/engine/api.php`**
   - The upload handler writes to `$MEDIA . '/'` instead of
     `$BASE . '/media/'`.
   - The returned URL stays `/media/<file>` (correct because `public/` is the
     web root).

4. **`cms/editor-src/editor.js`**
   - `CSS_URL = '/cms/assets/editor.css'` -> `/assets/editor.css`.
   - Rebuild so the bundled `public/assets/editor.js` carries the new URL.

5. **`cms/package.json`**
   - esbuild `build` and `dev` outfile `assets/editor.js` ->
     `../public/assets/editor.js` (paths are relative to the `cms/` cwd).

6. **`public/.htaccess`** (moved from `/.htaccess`)
   - Same rewrite rules; now interpreted relative to `public/`.

7. **`README.md` / `AGENTS.md`**
   - Dev command becomes `php -S 127.0.0.1:8910 -t public public/index.php`.
   - Document DocumentRoot = `public/` and the public/private split.

## URL impact

- `/media/...` — **unchanged**. Absolute `/media/` URLs already used across
  pages and blocks keep resolving, so no content files need editing.
- `/cms/assets/editor.js|css` -> `/assets/editor.js|css` — only the two
  references in `cms/app.php` and `cms/editor-src/editor.js` (plus the rebuilt
  bundle).

## Verification

- Audit `layouts/` and `blocks/` for any other absolute static-asset URLs
  (e.g. a site stylesheet) that would now 404 under the new web root.
- Run the existing `cms/tests` suite; check the tests for hardcoded root paths
  or assumptions about `index.php`'s location.
- Manual smoke test:
  - Load a page (renders).
  - Enter edit mode (`?edit=1`) — editor CSS/JS load from `/assets/`.
  - Upload an image — it lands in `public/media/` and renders via `/media/`.

## Out of scope

- Relocating `blocks/`, `layouts/`, or `pages/` under an `app/` directory.
- A root-level deny-all `.htaccess` fallback.
