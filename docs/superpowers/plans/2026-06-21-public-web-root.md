# public/ Web Root Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Move the front controller, media, and built editor assets into a new `public/` directory so the web server's DocumentRoot can point there, keeping `config.php`, `pages/`, `blocks/`, `layouts/`, and `cms/` unreachable over HTTP.

**Architecture:** Pure relocation + path refactor. `public/` becomes the only web-exposed directory. The engine in `cms/` and content at the project root are unchanged in location; only the three web-served things (entry point, `media/`, editor assets) move, plus the handful of paths/URLs that reference them.

**Tech Stack:** PHP (dependency-free engine), esbuild (editor bundle), Apache `.htaccess` + PHP built-in server for local dev.

## Global Constraints

- The PHP engine stays dependency-free; only the editor bundle uses npm/esbuild.
- `$ROOT`/`$BASE` in `cms/app.php` remain the project root so `blocks/`, `layouts/`, `pages/`, `config.php` resolve unchanged.
- Public media URLs stay `/media/<file>` and editor URLs become `/assets/...` — no other URL shapes change.
- Run the engine test suite by executing each file directly: `php cms/tests/<name>_test.php` (exit 0 = pass).

---

### Task 1: Establish the `public/` web root (entry point, rewrite rules, media)

Moves `index.php`, `.htaccess`, and `media/` into `public/`, repoints the front controller's `require`, and reroutes uploads to `public/media`. After this task the site serves from `public/` with media working.

**Files:**
- Move: `index.php` -> `public/index.php`
- Move: `.htaccess` -> `public/.htaccess`
- Move: `media/` -> `public/media/`
- Modify: `public/index.php` (require path)
- Modify: `cms/app.php` (add `$MEDIA`, update header comment)
- Modify: `cms/engine/api.php:92` (upload target)

**Interfaces:**
- Produces: `$MEDIA` (string, absolute path to `public/media`) — defined in `cms/app.php`, consumed by `cms/engine/api.php`.

- [ ] **Step 1: Move the files with git**

```bash
cd /Users/lukas/sitebrunch/block-cms
mkdir -p public
git mv index.php public/index.php
git mv .htaccess public/.htaccess
git mv media public/media
```

- [ ] **Step 2: Repoint the front controller's require**

In `public/index.php`, the engine is now one level up. Change the final line:

```php
require dirname(__DIR__) . '/cms/app.php';
```

The `cli-server` block above it is unchanged — `__DIR__` now resolves under `public/`, so `is_file(__DIR__ . $reqPath)` serves `public/media/*` and `public/assets/*` directly.

- [ ] **Step 3: Add `$MEDIA` and fix the header comment in `cms/app.php`**

Replace the top header comment block (lines 4-9) so it reflects the new layout, and add the `$MEDIA` definition:

```php
// CMS application, included by public/index.php (the front controller).
// $CMS    = this engine folder (cms/): engine, editor source, compiled cache.
// $ROOT   = project root: private user content (blocks, layouts, pages, config).
// $MEDIA  = public/media: web-served uploads, the only user dir under the web root.
$CMS   = __DIR__;
$ROOT  = dirname(__DIR__);
$BASE  = $ROOT;   // user-land paths resolve against the project root
$MEDIA = $ROOT . '/public/media';
```

- [ ] **Step 4: Reroute uploads to `$MEDIA` in `cms/engine/api.php`**

Change line 92 from `$BASE . '/media/' . $fname` to:

```php
    if (!move_uploaded_file($f['tmp_name'], $MEDIA . '/' . $fname)) {
```

The returned URL on the next line stays `'/media/' . $fname` (unchanged).

- [ ] **Step 5: Verify the engine test suite still passes**

The engine tests don't depend on the entry point's location, but confirm nothing regressed:

```bash
cd /Users/lukas/sitebrunch/block-cms
for f in cms/tests/*_test.php; do echo "== $f =="; php "$f" || break; done
```

Expected: each prints `pass=N fail=0`.

- [ ] **Step 6: Smoke-test page + media serving over HTTP**

```bash
cd /Users/lukas/sitebrunch/block-cms
php -S 127.0.0.1:8911 -t public public/index.php >/tmp/bcms-srv.log 2>&1 &
SRV=$!; sleep 1
echo "home:";   curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8911/
echo "media:";  curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8911/media/placeholder.svg
echo "config leak (want 404, no password):"
curl -s -w ' [%{http_code}]\n' http://127.0.0.1:8911/config.php | grep -q edit_password && echo "LEAK!" || echo "no leak"
kill $SRV
```

Expected: `home: 200`, `media: 200`, config line shows `[404]` and `no leak`.

- [ ] **Step 7: Commit**

```bash
git add -A
git commit -m "feat: move entry point and media into public/ web root

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 2: Relocate editor assets to `public/assets/`

Moves the editor's CSS and built JS under `public/assets/` and repoints the build output and the two references. After this task `/assets/editor.js` and `/assets/editor.css` serve from the web root.

**Files:**
- Move: `cms/assets/editor.css` -> `public/assets/editor.css`
- Delete: `cms/assets/editor.js` (stale bundle; rebuilt into `public/assets/`)
- Modify: `cms/package.json` (esbuild outfile, 2 scripts)
- Modify: `cms/editor-src/editor.js:32` (`CSS_URL`)
- Modify: `cms/app.php` (editor `<script src>`)
- Create: `public/assets/editor.js` (build output)

**Interfaces:**
- Consumes: `public/index.php` static passthrough from Task 1 (serves `/assets/*`).

- [ ] **Step 1: Move the CSS and drop the stale bundle**

```bash
cd /Users/lukas/sitebrunch/block-cms
mkdir -p public/assets
git mv cms/assets/editor.css public/assets/editor.css
git rm cms/assets/editor.js
```

- [ ] **Step 2: Point the esbuild output at `public/assets/`**

In `cms/package.json`, update both scripts (paths are relative to the `cms/` cwd):

```json
    "build": "esbuild editor-src/editor.js --bundle --minify --format=iife --target=es2019 --legal-comments=none --outfile=../public/assets/editor.js",
    "dev": "esbuild editor-src/editor.js --bundle --format=iife --target=es2019 --sourcemap --watch --outfile=../public/assets/editor.js"
```

- [ ] **Step 3: Update the CSS URL in the editor source**

In `cms/editor-src/editor.js` line 32, change `'/cms/assets/editor.css'` to:

```js
  var CSS_URL = '/assets/editor.css';
```

- [ ] **Step 4: Update the injected `<script src>` in `cms/app.php`**

In `bcms_inject_editor()` (line 86), change `/cms/assets/editor.js` to:

```php
    $foot = '<script id="bcms-js" src="/assets/editor.js" defer></script>';
```

- [ ] **Step 5: Rebuild the bundle**

```bash
cd /Users/lukas/sitebrunch/block-cms/cms
npm run build
```

Expected: esbuild prints a summary line and `../public/assets/editor.js` is written. Confirm the new URL is baked in and the old one is gone:

```bash
cd /Users/lukas/sitebrunch/block-cms
grep -c "/assets/editor.css" public/assets/editor.js   # expect >= 1
grep -c "/cms/assets" public/assets/editor.js           # expect 0
```

- [ ] **Step 6: Smoke-test asset serving over HTTP**

```bash
cd /Users/lukas/sitebrunch/block-cms
php -S 127.0.0.1:8911 -t public public/index.php >/tmp/bcms-srv.log 2>&1 &
SRV=$!; sleep 1
echo "js:";  curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8911/assets/editor.js
echo "css:"; curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8911/assets/editor.css
kill $SRV
```

Expected: both `200`.

- [ ] **Step 7: Remove the now-empty `cms/assets` dir and commit**

```bash
cd /Users/lukas/sitebrunch/block-cms
rmdir cms/assets 2>/dev/null || true
git add -A
git commit -m "feat: serve editor assets from public/assets

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```

---

### Task 3: Update docs and run full verification

Updates the dev-server command and architecture notes, then runs the full test suite plus an end-to-end HTTP + security smoke as the final gate.

**Files:**
- Modify: `README.md` (dev command + web-root note)
- Modify: `AGENTS.md` (dev command + architecture note)

- [ ] **Step 1: Update the dev-server command in both docs**

In `README.md` (line ~15) and `AGENTS.md` (line ~287), replace:

```
php -S 127.0.0.1:8910 index.php
```

with:

```
php -S 127.0.0.1:8910 -t public public/index.php
```

- [ ] **Step 2: Document the web root in `README.md`**

Near the existing "Editing and public viewing both work on the same box." note (line ~86), add a sentence:

```
The web server's DocumentRoot must point at `public/` — the only web-exposed
directory. Everything else (config.php, pages/, blocks/, layouts/, cms/) stays
private at the project root.
```

- [ ] **Step 3: Update the architecture note in `AGENTS.md`**

Find any description of the root-as-web-root layout and update it to state that `public/` holds the entry point, `media/`, and `assets/`, and is the DocumentRoot; the project root holds private content and the `cms/` engine. (Search: `grep -n "web root\|index.php\|project root" AGENTS.md` and adjust the matching prose.)

- [ ] **Step 4: Run the full engine test suite**

```bash
cd /Users/lukas/sitebrunch/block-cms
fail=0
for f in cms/tests/*_test.php; do echo "== $f =="; php "$f" || fail=1; done
echo "SUITE_FAIL=$fail"
```

Expected: every file prints `pass=N fail=0` and `SUITE_FAIL=0`.

- [ ] **Step 5: Full end-to-end HTTP + security smoke**

```bash
cd /Users/lukas/sitebrunch/block-cms
php -S 127.0.0.1:8911 -t public public/index.php >/tmp/bcms-srv.log 2>&1 &
SRV=$!; sleep 1
for u in / /media/placeholder.svg /assets/editor.js /assets/editor.css; do
  printf '%-28s ' "$u"; curl -s -o /dev/null -w '%{http_code}\n' "http://127.0.0.1:8911$u"
done
echo -n "config.php leak check: "
curl -s "http://127.0.0.1:8911/config.php" | grep -q edit_password && echo "LEAK!" || echo "safe"
echo -n "page.json leak check:  "
curl -s "http://127.0.0.1:8911/pages/index.html" | grep -q "<" && echo "served?" || echo "safe"
kill $SRV
```

Expected: `/`, `/media/placeholder.svg`, `/assets/editor.js`, `/assets/editor.css` all `200`; both leak checks print `safe`.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "docs: document public/ web root and dev command

Co-Authored-By: Claude Opus 4.8 (1M context) <noreply@anthropic.com>"
```
