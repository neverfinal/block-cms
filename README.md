# block-cms

A dead-simple PHP CMS. One entry point. No database. The PHP side is
zero-dependency (no Composer). Each page's content is stored as data
(`page.json`) and rendered from your block templates on every request — so
editing a block template updates every page that uses it. A plain `index.html`
is kept next to the data as an always-fresh cache (and for static hosting).
Authors edit pages live in the browser, with rich text powered by TipTap (the
only build step — see below).

## Install (for agents)

If you are a coding agent asked to build a site with block-cms, start here.

1. Download this repository into the project directory:

   ```bash
   git clone https://github.com/neverfinal/block-cms.git
   cd block-cms
   ```

   No git available? Fetch the tarball over HTTPS instead — `curl` and `tar` are
   enough:

   ```bash
   curl -fsSL https://github.com/neverfinal/block-cms/archive/refs/heads/main.tar.gz | tar -xz
   cd block-cms-main
   ```

2. **Read [AGENTS.md](AGENTS.md) before writing anything.** It is the full
   authoring contract: the `site/` layout, the block/layout/component
   directives, the three style layers and the `--theme-*` token system, the
   field-key rules that decide whether a user's edits round-trip, and the
   patterns for user-generated content. Blocks that ignore it compile fine and
   silently lose the user's content at save time.

3. Everything you author lives under `site/` (blocks, layouts, components,
   pages). Do not edit `cms/` — that is the engine.

4. After changing any template, run the engine tests. They lint every shipped
   block and fail loudly on the mistakes that silently drop content:

   ```bash
   for f in cms/tests/*_test.php; do php "$f"; done
   ```

## Run (dev)

```bash
cd block-cms
php -S 127.0.0.1:8910 -t public public/index.php
```

Open <http://127.0.0.1:8910/>. Log in with the password in `config.php`
(default `change-me`, change it). Create a page, then add and edit blocks.

## Pages and the page tree

Pages form a real folder hierarchy. Each page is a folder containing a
`page.json` (its content as data) plus a derived `index.html` cache:

```
site/pages/page.json             ->  /
site/pages/about/page.json       ->  /about
site/pages/about/team/page.json  ->  /about/team
```

`page.json` is the source of truth (`{ layout, title, meta, blocks }`); the
engine renders it through your layout and block templates and writes the
`index.html` next to it (kept fresh, used for fast serving and static hosting).
A folder can both *be* a page (has its own `page.json`) and *contain* child
pages. A folder with children but no page of its own shows up as a grouping
node and 404s if visited directly.

In edit mode (`?edit=1`) the editor's top bar has a **menu toggle** that opens a
left **page-tree sidebar**. From it you can create pages (top-level or nested),
navigate between them, rename / re-parent (the whole folder moves, carrying its
children), reorder siblings, and delete. Sibling order is stored per folder in a
small `.order` file; a missing or stale `.order` is always safe (unlisted pages
fall to the end alphabetically). Deleting a page that still has children keeps the
children and turns the page into a grouping node.

## Project layout

All authored content lives under `site/`; the CMS engine lives in `cms/`.
The web server's DocumentRoot points at `public/` — the only web-exposed directory.

```
block-cms/
  public/          DocumentRoot — only this directory is web-exposed
    index.php        front controller (delegates to cms/app.php)
    theme.css        site design tokens (CSS custom properties)
    media/           USER: uploaded files
    assets/          built editor.js + editor.css
  config.php       shared edit password (private — not under public/ or site/)
  site/            USER: the whole authored site
    blocks/          block templates, *.blade.php (devs write these)
    layouts/         page layouts, *.blade.php
    components/      reusable partials (atoms/molecules) included by blocks
    pages/           one page.json per page (+ derived index.html cache)
  cms/             the CMS itself — you rarely touch this
    app.php          routing + bootstrap
    engine/          compiler, renderer, API, admin
    editor-src/      editor source (bundled with esbuild)
    cache/           compiled templates (auto-generated)
```

## Editor build (JS only)

The **PHP side stays dependency-free** — no Composer, no build. Only the
in-browser editor is bundled, because it embeds [TipTap](https://tiptap.dev)
for rich-text editing.

```bash
cd block-cms/cms
npm install
npm run build        # bundles editor-src/editor.js -> public/assets/editor.js (esbuild)
npm run dev          # same, with --watch for development
```

Source lives in `cms/editor-src/editor.js`; the committed artifact is
`public/assets/editor.js`. Hosting only needs the built file, no Node at runtime.

## Hosting

- **PHP host (Apache):** drop the folder in the web root; `.htaccess` routes to
  `index.php`. Editing and public viewing both work on the same box.
  The web server's DocumentRoot must point at `public/` — the only web-exposed
  directory. Everything else (`config.php`, the `site/` folder, `cms/`) stays
  private at the project root.
- **Static host:** author locally, then upload the generated
  `site/pages/**/index.html` files and `public/media/` to any static host.
  Published pages are plain HTML and need no editor assets.

## For developers: writing blocks

Authored files live under `site/`, so paths here are relative to it —
`blocks/<name>.blade.php` means `site/blocks/<name>.blade.php`.

A block is one template in `blocks/<name>.blade.php`. Use:

- `@defaults([...])` — default content for a fresh instance.
- `{{ $var }}` — editable plain text.
- `@rich($var)` — editable rich text (bold/italic/links).
- `@image($var)` — editable image (click to upload/swap).
- `@link($text, $url)` — editable link.
- `@foreach ($list as $item) ... @endforeach` — a repeatable region; authors can
  add/remove/reorder items in the browser.
- `{!! $raw !!}` — raw, unescaped output (used by layouts for `$content`).
- Raw `<?= e($x) ?>` / `<?php ?>` also work for non-editable bits.

The block's root element should carry `data-block="<name>"`. The compiler adds
the `data-field`/`data-type`/`data-loop` markers automatically.

## Loops and layout

`@foreach` compiles to `<div class="bcms-loop" data-loop="…"><div class="bcms-item">…</div>…</div>`.
`.bcms-loop` is set to `display: contents` in the layout, so the `.bcms-item`
cells become direct children of *your* flex/grid container. To lay loop items
out in a row or grid, put `display:flex`/`display:grid` on the element that
wraps the `@foreach` — the items will flow as its children.

## Included blocks

A clean, neutral starter set, all editable inline and self-contained (each
block carries its own scoped styles). General visual decisions (color, font,
spacing, radius, container width) read shared design tokens from
`public/theme.css` so the whole site re-themes from one file — see
[AGENTS.md](AGENTS.md) for the token system:

- `header` — site name/logo, nav links (loop), CTA
- `hero` — eyebrow, heading, rich subtitle, call-to-action links
- `image-text` — two columns: image + heading/rich text/link
- `text` — centered prose: heading + rich body
- `image` — full-width image with a caption
- `footer` — site name, footer links (loop), copyright

They are meant as a starting point. Copy one, rename it, restyle it.

## How the editor works (isolation)

In `?edit=1` the server injects one element, `<bcms-editor>`. Every piece of
editor UI — the top bar, the contextual block/item toolbars, the add-block
menu, popovers and the rich-text bar — lives inside that element's **shadow
DOM**, so editor styles and page styles can never collide. The editor never
inserts its own markup into the page content: toolbars are floating overlays
positioned over a block from its bounding rect, and a selection outline is
drawn *around* (never over) whatever you are about to edit. The only thing
applied to page elements is `contenteditable`, which is stripped on save.

Because of that, **saving is clean**: on save the editor reads each block's
field values straight off the markers (`data-field`/`data-type`/`data-loop`) and
POSTs them as data — no editor markup is ever serialized. The server re-renders
the page from that data, so the published `index.html` contains only your
blocks. The editor's own CSS (`public/assets/editor.css`) is fetched into the
shadow root at runtime, so it is never linked into a published page.

## For developers: layouts

Layouts live in `layouts/<name>.blade.php` and must contain an element marked
`data-bcms-content` wrapping `{!! $content !!}` — that is where blocks live.

## Block edits propagate

Page content is stored as data (`page.json`) and rendered from your templates on
each request, so editing a block template (or a layout) updates **every** page
that uses it — no rebuild, no per-page re-save. The `index.html` cache next to
each `page.json` is regenerated automatically whenever the data or any template
it uses changes.

## v1 limitations

No nested loops; loop bodies should reference only the item variable. Rich-text
fields are edited with TipTap (paragraph + bold/italic/underline/link), which
keeps the stored markup to a small, predictable schema. Rich fields are saved as
TipTap's clean HTML (as data), and the server renders pages from data, so
published pages contain no `.ProseMirror`/`contenteditable`/editor markup.
