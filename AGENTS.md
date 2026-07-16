# AGENTS.md

Guide for authoring **user-land** content in block-cms: how to create blocks,
where styling lives, and how to create layouts (templates) and pages (content).

This file covers the parts you write by hand or with an agent. It does **not**
cover the CMS engine, which lives in `cms/` and you should not need to touch.

**Agent scope.** A coding agent's normal job here is to author **blocks** and
**layouts** (the templates). It should **not** create or edit page content under
`pages/` (`page.json`, `.order`, `index.html`) — that content is authored by the
user in the browser editor. The exception: if the user explicitly asks the agent
to create or edit a page, it may do so — but it should confirm with the user
first before writing anything under `pages/`.

## The shape of a project

```
block-cms/
  public/          DocumentRoot — the only web-exposed directory
    index.php        front controller
    theme.css        site design tokens (CSS custom properties)
    media/           uploaded files (images, etc.)
    assets/          built editor.js + editor.css
  site/            YOU author everything here — the whole authored site:
    blocks/          reusable content blocks (devs write them)
    layouts/         page templates (the html/head/body shell)
    components/      reusable partials (atoms/molecules) included by blocks
    pages/           content as data: one page.json (+ index.html cache) per page
  config.php       edit password  (private — not under public/, not under site/)
  cms/             the engine. Do not edit this for content work.
```

Everything you author lives under **`site/`**: blocks, layouts, components, and
pages. **Paths in this guide are written relative to `site/`** — e.g.
`blocks/<name>.blade.php` means `site/blocks/<name>.blade.php`,
`components/<ref>.blade.php` means `site/components/<ref>.blade.php`. Only
`config.php` (project root), `public/theme.css`, and `public/media/` sit outside
`site/`.

Three things you create: **blocks**, **layouts**, and **pages**. Blocks and
layouts are Blade-flavoured templates (`*.blade.php`) you write. Pages are
content data (`page.json`), normally produced by authoring in the browser
editor, not written by hand.

## Where styling lives

There are three separate style layers. Keep them separate.

1. **Design tokens live in `public/theme.css`.** It is the single source of truth
   for the site's look, exposed as CSS custom properties on `:root`. **You define
   the tokens** — their names and values are this project's design system, not a
   fixed set. Give a token to every decision the site makes site-wide: type
   families, the text/color scale, surfaces, accents, borders, radii, spacing and
   container rhythm, shadows, motion. The shipped `theme.css` is one example
   palette — rewrite it to suit the project. Keep all content tokens under a
   single, consistent prefix (the starter uses `--theme-*`) so they never collide
   with the editor's chrome palette. The layout links the file once, so the tokens
   reach every block in both the public and the edit view; re-theming the whole
   site is an edit to this one file.
2. **Block styles live inside each block,** and **read the tokens.** Every block
   ships its own scoped `<style>` with its own class prefix (for example
   `.bc-header`), so it stays copy-and-rename portable. But for any **general**
   visual decision — color, font, radius, spacing, container width, shadow — the
   block reads a token (`color: var(--theme-ink)`) instead of repeating a literal.
   That keeps the site DRY and consistent: change a token once, every block
   follows. Hard-code a literal only for a value that is genuinely one-off to that
   block; if the same literal repeats across blocks, promote it to a token in
   `theme.css`. Component styles follow the same scoped-prefix + `--theme-*` rule
   and are emitted once per page — see "Reusable components" below.
3. **Global and base styles live in the layout.** The layout `<head>` links
   `theme.css`, then holds the reset, base typography, web fonts, and any
   site-wide rules (which themselves read the tokens). It must also keep the loop
   rule described below.
4. **Editor chrome styles live in `public/assets/editor.css`.** That is the editor
   UI, rendered in a shadow DOM. It never touches your content and you never use
   it for content styling. Its palette (`--c-*` / `--panel` / `--accent`) is the
   editor's own and is **off-limits to content**; keeping content tokens under
   their own prefix keeps the two from clashing.

For the tokens this project currently defines, read `public/theme.css`.

## Creating a block

A block is one template at `blocks/<name>.blade.php`. The file name is the block name.
The block's root element should carry `data-block="<name>"`.

You write content and editable fields with a small template language. The
compiler turns your directives into the right HTML and **adds the editor markers
automatically** (`data-field`, `data-type`, `data-loop`, and the hidden loop
template). You never write those markers yourself.

### Editable field directives

| You write | Becomes | Editable as |
| --- | --- | --- |
| `{{ $title }}` | escaped text in a `<span>` | plain text |
| `@rich($body)` | a rich-text region `<div>` | bold / italic / underline / link |
| `@image($photo)` | an `<img>` | click to upload or swap, with alt text |
| `@link($label, $url)` | an `<a href>` | text + URL |
| `@foreach ($items as $item) ... @endforeach` | a repeatable region | add / remove / reorder items |
| `@slot($body)` | a droppable region holding nested blocks | drop / remove / reorder child blocks |

Other directives:

- `@inline` marks a **flat** block (`blocks/<name>.blade.php`) as usable nested
  inside a slot, in addition to top-level. It is stripped at compile and emits
  nothing.
- `@slot($body, ['headline','content/*'])` restricts what a slot accepts to the
  listed block names and/or `group/*` globs; an unrestricted `@slot($body)`
  accepts any inline-capable block. See "Nested blocks (slots)" below.
- `@defaults([...])` declares the default content for a fresh instance. It must
  be a plain PHP array literal. It is used when the block is first added from the
  picker.
- `{!! $raw !!}` outputs raw, unescaped HTML (rarely needed in blocks).
- `{{-- comment --}}` is a template comment, removed at compile time.
- Plain `<?= e($x) ?>` and `<?php ... ?>` also work for non-editable bits. `e()`
  escapes for safe HTML output.

### Loops and layout

`@foreach ($nav as $item) ... @endforeach` compiles to:

```
<div class="bcms-loop" data-loop="nav">
  <div class="bcms-item"> ...item... </div>
  ...
</div>
```

`.bcms-loop` is set to `display: contents` in the layout, so each `.bcms-item`
becomes a direct child of **your** container. To lay items out in a row or grid,
put `display:flex` or `display:grid` on the element that wraps the `@foreach`.

Give each editable inside a loop item a **distinct array key**. Each field is
named after the last `['key']` (or `$var`) in its expression. For `@link`, the
name comes from the URL expression, so `@link($item['label'], $item['url'])` is
one link field named `url`. The editor uses these names to copy sensible defaults
into new items, so distinct keys matter.

Loops do not nest in v1. A loop body should reference only its item variable.

### Example block

`blocks/feature.blade.php`:

```php
@defaults([
  'heading' => 'Why teams choose us',
  'items'   => [
    ['title' => 'Fast',     'text' => 'Ships in milliseconds.'],
    ['title' => 'Simple',   'text' => 'No database to run.'],
    ['title' => 'Portable', 'text' => 'Plain HTML output.'],
  ],
])
<section class="bc-feature" data-block="feature">
  <style>
    /* Scoped to this block. General decisions read the --theme-* tokens. */
    .bc-feature { padding: var(--theme-section-y) var(--theme-gutter); background: var(--theme-bg); font-family: var(--theme-font-sans); }
    .bc-feature__h { max-width: var(--theme-container); margin: 0 auto 32px; font-size: 28px; font-family: var(--theme-font-serif); color: var(--theme-ink-strong); }
    .bc-feature__grid { max-width: var(--theme-container); margin: 0 auto; display: grid; gap: 24px; grid-template-columns: repeat(3, 1fr); }
    .bc-feature__title { font-weight: 600; margin: 0 0 6px; color: var(--theme-ink-strong); }
    .bc-feature__text { margin: 0; color: var(--theme-muted); }
    @media (max-width: 720px) { .bc-feature__grid { grid-template-columns: 1fr; } }
  </style>
  <h2 class="bc-feature__h">{{ $heading }}</h2>
  <div class="bc-feature__grid">
    @foreach ($items as $item)
      <div>
        <p class="bc-feature__title">{{ $item['title'] }}</p>
        <p class="bc-feature__text">{{ $item['text'] }}</p>
      </div>
    @endforeach
  </div>
</section>
```

Note where the styles are (inside the block), that the grid lives on the wrapper
around the `@foreach`, and that the colors, fonts and spacing read `--theme-*`
tokens rather than repeating literals.

The starter set in `blocks/` (header, hero, image-text, text, image, footer) are
good models. Copy one, rename it, restyle it.

## Nested blocks (slots)

A block can host other blocks. Declare a region with `@slot($body)`; its children
are stored in the block's data under that key as `[{block,data},…]` and render
recursively. Restrict what a slot accepts with a whitelist of block names and/or
`group/*` globs: `@slot($body, ['headline','content/*'])`. An unrestricted slot
accepts any inline-capable block.

A block becomes usable *inside* a slot in one of two ways:

- Put it in a **group subfolder**: `blocks/<group>/<name>.blade.php`, referenced as
  `group/name`. Group blocks are inline-only (never shown in the top-level picker).
- Or add `@inline` to a **flat** block so it works both top-level and nested.

Rules:
- A slot name must not collide with a field or loop key in the same block.
- Don't name a `@foreach` item field `block`. Slot children and loop items are
  both arrays in the data bag; they're told apart structurally (a slot child is
  an array entry carrying a `block` key), so a loop item with a `block` field
  would be mistaken for a nested block.
- Block refs are `name` or one `group/name` segment (lowercase slug chars).
- Nesting is capped at depth 10.

## Reusable components (atomic design)

A **component** is an author-time partial at `components/<ref>.blade.php`,
included from a block with `@component('ref', [props])`. It is expanded at
**compile time**: its markup is spliced directly into the calling block, so any
editable directives inside it round-trip into the **block's** `page.json` under
the caller's field keys, not under any identity of their own.

A component is **not** a block: it never appears in the picker, is never
editor-droppable, and has no independent entry in a page's data. If you want a
unit the user adds, removes, or reorders in the editor, that's a block (or a
`@slot` child), not a component.

**Directory convention.** Group components by complexity, matching atomic
design:

```
components/atoms/       smallest reusable pieces (e.g. a button)
components/molecules/   small compositions of atoms
components/organisms/   larger compositions
```

This is convention only — the engine just resolves `components/<ref>.blade.php`;
a ref may nest 1–4 slug segments.

### Syntax + worked example

`components/atoms/button.blade.php`:

```php
{{-- Author-time atom: a styled call-to-action link. Include from a block with
     distinct prop keys, e.g. @component('atoms/button', ['label' => $cta_text, 'url' => $cta_url]).
     The editable text + URL round-trip into the calling block's data. --}}
<style>
  /* @link emits its own <a>; style the inner anchor via the wrapper so anchors
     never nest. General decisions read the --theme-* tokens. */
  .bc-btn > a {
    display: inline-block;
    padding: 12px 22px;
    text-decoration: none;
    border-radius: var(--theme-radius);
    background: var(--theme-accent);
    color: var(--theme-on-accent, #fff);
    font-family: var(--theme-font-sans);
    font-weight: 600;
  }
</style>
<span class="bc-btn">@link($label, $url)</span>
```

`blocks/cta.blade.php`:

```php
@defaults([
  'heading'  => 'Ready to get started?',
  'cta_text' => 'Get started',
  'cta_url'  => '/contact',
])
<section class="bc-cta" data-block="cta">
  <style>
    .bc-cta { padding: var(--theme-section-y) var(--theme-gutter); text-align: center; background: var(--theme-bg); }
    .bc-cta__h { max-width: var(--theme-container); margin: 0 auto 24px; font-family: var(--theme-font-serif); font-size: 30px; color: var(--theme-ink-strong); }
  </style>
  <h2 class="bc-cta__h">{{ $heading }}</h2>
  @component('atoms/button', ['label' => $cta_text, 'url' => $cta_url])
</section>
```

The `@link($label, $url)` inside the atom compiles against the **caller's**
scope: `$label` is `$cta_text` and `$url` is `$cta_url` at the point of
inclusion, so the compiled link field keys to the block's own `cta_text` /
`cta_url` — there is no separate "button" entity in `page.json`.

### The field-key rule

Each `@component(...)` include's prop **expressions** become the field keys
inside the expanded markup — there is no per-instance identity to disambiguate
them. If a block includes the same component twice, **give each include
distinct prop keys** (e.g. `['label' => $a_text]` for one call and
`['label' => $b_text]` for the other) so they compile against different
variables. Two includes that resolve to the same key collide, and one instance
overwrites the other on save. The test suite lints this:

```bash
for f in cms/tests/*_test.php; do php "$f"; done
```

### Styles

A component ships its own scoped `<style>`, class-prefixed and reading
`--theme-*` tokens like any block style. No matter how many times a component
is used across a page, its `<style>` is emitted **once per page** — repeat
includes are deduped automatically. Keep a component's markup minimal; for
example wrap `@link` and style the inner anchor from the wrapper, since anchors
must not nest.

### When to reach for which

- **`@component`** — author-time reuse of shared markup or atoms inside a
  block. Not user-composable; the user never sees it as a separate thing to
  add, remove, or reorder.
- **block** — a top-level content unit the user adds to a page from the
  picker.
- **`@slot`** — user-composable nesting: the user drops, removes, and reorders
  child blocks in the editor.

### Out of scope

Components have no `@defaults`, no `@options`, and no slots of their own.
Defaults live in the calling block; a component is pure markup that is spliced
into whatever block includes it.

## Patterns for user-generated content

Blocks exist to be filled in by a real user, not to look good only with the
lorem ipsum you wrote them with. Keep these in mind when authoring:

- **Sensible non-empty `@defaults`.** A fresh instance must look intentional,
  never broken — give every field and every loop item a block reads a
  realistic default, not an empty string or an empty array.
- **Unknown-length content.** Use `@foreach` for lists the user grows or
  shrinks, and `@slot` for sections the user arranges. Never hard-code a fixed
  number of items a user is expected to fill in.
- **Long/short text resilience.** Style for overflow and wrapping
  (`overflow-wrap`, a sensible `max-width`, no fixed heights that clip). Real
  content is both longer and shorter than the lorem ipsum you tested with.
- **Images.** Always use `@image($x)` so alt text is editable and stored
  (`<key>_alt`); provide a placeholder default so an unset image still renders
  something reasonable.
- **Stable field keys.** Renaming a `data-field` key orphans values that
  existing pages stored under the old key — keep keys stable across edits.
- **Editable fields must be simple.** Only `{{ $var }}` / `{{ $item['key'] }}`
  round-trip soundly. Output computed values with non-editable
  `<?= e(...) ?>` instead. This applies equally to component props destined
  for editable directives inside the component: pass a `$var` or `['key']`,
  not a literal or a computed expression, or the value won't round-trip.
- **Escape by default.** `{{ }}` and `e()` escape; reserve `{!! !!}` for
  trusted, non-user markup (never for user-editable content).

## Creating a layout (template)

A layout is a page shell at `layouts/<name>.blade.php`. It is the `html` / `head` /
`body`, the global styles, and the slot where blocks render.

Requirements:

- It must contain an element marked `data-bcms-content` wrapping `{!! $content !!}`.
  That is where blocks live.
- It must link the tokens with `<link rel="stylesheet" href="/theme.css">` in the
  `<head>` before its own styles, so every block can read `--theme-*`.
- It must include `.bcms-loop { display: contents; }` in its styles, so loop
  items flow as direct children of their containers in both the public and edit
  views.
- `$title` is available (the page title). Output it with `<?= e($title ?? 'Untitled') ?>`.

### Example layout

`layouts/default.blade.php`:

```php
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Untitled') ?></title>
  <link rel="stylesheet" href="/theme.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: var(--theme-font-sans); color: var(--theme-ink); background: var(--theme-bg); line-height: 1.6; }
    img { max-width: 100%; height: auto; display: block; }
    /* Required: lets author flex/grid containers treat each .bcms-item as a direct child. */
    .bcms-loop { display: contents; }
  </style>
</head>
<body>
  <main data-bcms-content>{!! $content !!}</main>
</body>
</html>
```

Most pages use `default`. Add more layouts when you need a different shell.

## Creating content (pages)

A page's content is stored as **data**, not as rendered HTML. There is no
database — each page is a small JSON document.

### Page structure on disk

Every page is a folder containing `page.json` (the content) plus a derived
`index.html` cache:

```
site/pages/page.json              ->  /
site/pages/about/page.json        ->  /about
site/pages/about/team/page.json   ->  /about/team
```

`page.json` is the source of truth:

```json
{ "layout": "default", "title": "About", "meta": { "description": "..." },
  "blocks": [ { "block": "hero", "data": { "heading": "Hi", "cta_url": "/x" } } ] }
```

The engine renders it through the page's layout and each block's template on
every request, then writes `index.html` next to it (kept fresh, used for fast
serving and static hosting). Because rendering reads the templates live, editing
a block template updates every page that uses it. A folder can both be a page
(has its own `page.json`) and contain child pages. Path segments must be
lowercase slugs (`a-z`, `0-9`, `-`).

### How to create and edit content

You normally do not write page HTML by hand. Author it in the browser:

1. Run the dev server (see Quick start) and open the site.
2. Log in (the password is in `config.php`).
3. Use the page-tree sidebar (the menu button in the top bar) to create a page,
   top-level or nested. A new page starts from the chosen layout with empty content.
4. On an empty page, click the "Add your first block" zone. Otherwise use the
   "Add block" button or a block's "add after" control.
5. Edit fields in place: type text, edit rich text, click images to upload, edit
   links, add and reorder loop items. Set page SEO and meta with the globe button.
6. Click Save. The editor reads each block's field values off its markers and
   writes them to `pages/<path>/page.json`; the engine re-renders the
   `index.html` cache from that data.

Sibling order in the tree is stored per folder in a small `.order` file. You do
not edit it by hand.

A page can also be created programmatically with `POST /api/page` (field `slug`,
the path), which writes an empty `page.json`. Saving is `POST /api/save?slug=<path>`
with a JSON body (`{ layout, title, meta, blocks }`). These exist mainly for the
editor. Legacy pages that still have only an `index.html` keep working and are
converted to `page.json` on first save.

## Rules and gotchas

- **Block edits propagate.** Page content is stored as data and rendered from
  your templates on each request, so changing a block template (or a layout)
  updates **every** page that uses it — no rebuild, no per-page re-save. Keep a
  block's `data-field` keys stable across edits; renaming a field key orphans the
  values existing pages stored under the old key.
- **Style content with `--theme-*` tokens; keep it DRY.** General visual decisions
  (color, font, radius, spacing, container width, shadow) read the tokens from
  `public/theme.css` so the site stays consistent and re-themes from one file. If
  the same literal repeats across blocks, it belongs in `theme.css` as a token —
  hard-code only genuinely one-off values.
- **Do not reference the CMS chrome palette in blocks or layouts.** The
  `--c-*` / `--panel` / `--accent` variables are for the editor UI only. Content
  uses the `--theme-*` tokens, never the chrome palette.
- **Do not hand-write `data-field` / `data-type` / `data-loop` markers.** The
  compiler adds them. Write the directives instead.
- **Do not put editor UI in your content.** The editor injects all of its own UI
  into a shadow DOM and strips its scaffolding on save, so saved pages stay clean.
- **Keep loop bodies referencing only the item variable.** No nested loops in v1.
- **Slot folders are groups, not slot bindings.** `blocks/<group>/` organizes
  inline blocks you reference in a slot's whitelist (`group/*`). The folder name
  is a free-chosen group, independent of any slot's name.
- **Agents edit templates, not content.** An agent authors blocks and layouts;
  it leaves `pages/` to the browser editor. Only touch page content when the user
  explicitly asks, and confirm with them first before writing under `pages/`.
- **Change the default password on first touch.** `config.php` ships with
  `edit_password => 'change-me'`. The first time you read or change a project, if
  the password is still `change-me`, set it to a strong, unique value and tell the
  user the new password (it gates the editor — leaving the default is a security
  hole).
- **Slugs and path segments** are lowercase `a-z`, `0-9`, and `-` only.
- **Only a simple `{{ $var }}` / `{{ $item['key'] }}` is a sound editable field.**
  Every `{{ … }}` becomes an editable text field keyed by its last `$var` or
  `['key']`. A computed interpolation like `{{ strtoupper($x) }}` or
  `{{ date('Y') }}` still becomes editable but its key can't round-trip — output
  computed values with non-editable `<?= e(…) ?>` instead. Two editable fields in
  the same scope must not share a key (the second overwrites the first on save),
  and an `@options` key must not equal a field/loop/slot name in the same block.
- **A loop item's root element must keep its `class="bcms-item"`** (the compiler
  adds it). The editor only saves loop items carrying that class; drop it and new
  items render but vanish on save.

## Check your blocks (and recovering a page)

After authoring or editing blocks, run the engine tests — they also lint every
block in `blocks/` for the silent data-loss mistakes above and fail loudly if a
block would drop a user's edits:

```bash
for f in cms/tests/*_test.php; do php "$f"; done   # each prints pass=N fail=0
```

If a save ever goes wrong (a bad edit, an accidental wipe), the previous good
version of a page is kept next to it as `pages/<path>/page.json.bak`. To restore,
copy it back over `page.json`; the page re-renders on the next request.

## Quick start

```bash
cd block-cms
php -S 127.0.0.1:8910 -t public public/index.php
```

Open <http://127.0.0.1:8910/>, log in, and start authoring. If you change the
editor source under `cms/`, rebuild it with `cd cms && npm run build`. Editing
blocks, layouts, and pages needs no build step.

## Working with git (for agents)

Keep the user's project under version control, but let the user own anything
that leaves their machine.

- **Initialise locally.** When you start working on a project, if `git` is
  installed and the directory is not already a repo, run `git init` and commit as
  you work, so changes are tracked and reversible. (A sensible `.gitignore` ships
  with the project.)
- **Don't push on your own.** Only push if the user has **manually configured a
  remote**. Never add a remote or create one yourself.
- **If a remote is configured, the user is the authority.** Treat the user as the
  authoritative source for all git work: do not push, pull, fetch, rebase,
  force-push, or switch/merge branches against the remote unless the user
  explicitly tells you to. Local commits are encouraged; anything touching the
  remote or rewriting shared history is the user's call — ask first.

## Upgrading the CMS (for agents)

The CMS engine is maintained upstream at
**<https://github.com/neverfinal/block-cms>**. An upgrade replaces the **engine**
with a newer version while leaving **your site** (content, theme, config) untouched.

**Always read `cms/UPDATE.md` in the new version first.** Before changing a single
file, fetch the target version and, if it ships a `cms/UPDATE.md`, read it end to
end and follow it. It is the authoritative, version-specific upgrade guide:
it lists breaking changes, required data migrations, and any manual steps for that
release. If `cms/UPDATE.md` is present, its instructions **override** the generic
procedure below wherever they differ. If it is absent, proceed with the generic
procedure.

### What an upgrade MAY replace (engine — overwrite with the new version)

- `cms/app.php`
- `cms/engine/**`
- `cms/editor-src/**`
- `cms/tests/**`
- `cms/package.json`, `cms/package-lock.json`
- `public/index.php` (the shipped front controller)
- `public/assets/editor.js`, `public/assets/editor.css` (the built editor)
- `public/.htaccess` (the shipped rewrite rules) — only if the release changes it

### What an upgrade MUST NOT touch (your site — never overwrite)

- `site/**` — your whole authored site: `site/blocks/**`, `site/layouts/**`,
  `site/components/**` (templates) and `site/pages/**` (`page.json`, `.order`,
  `index.html`)
- `public/media/**` — your uploads
- `public/theme.css` — your design tokens
- `config.php` — your password and settings
- `cms/cache/**` — regenerated; clear it, don't copy upstream's
- `cms/node_modules/**` — local install; reinstall instead of copying

### Generic procedure (when `cms/UPDATE.md` doesn't say otherwise)

1. **Confirm with the user** before starting — an upgrade changes the engine.
2. Ensure the working tree is clean / backed up (commit or stash) so the upgrade
   is reversible.
3. Fetch the target version of `neverfinal/block-cms` (e.g. `git clone` to a temp
   dir, or download the release).
4. **Read its `cms/UPDATE.md` if present and follow it.**
5. Copy the "MAY replace" files/dirs from the new version over the local ones.
   Do **not** copy anything from the "MUST NOT touch" list.
6. Apply any data migrations the `UPDATE.md` calls for (e.g. `site/pages/**/page.json`
   shape changes). Only touch `site/pages/` when the upgrade explicitly requires it.
7. Rebuild the editor if the source changed: `cd cms && npm install && npm run build`.
8. Clear the cache: remove `cms/cache/*` (keep `cms/cache/.gitkeep`).
9. Verify: run the engine tests (`for f in cms/tests/*_test.php; do php "$f"; done`,
   each prints `pass=N fail=0`), start the dev server, and load a page plus the
   editor to confirm everything renders.
10. Report what changed back to the user.
