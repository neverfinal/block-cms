# Nested block slots — design

**Date:** 2026-06-11
**Status:** Approved for planning

## Goal

Let blocks be composed: a *container* block can declare droppable regions
("slots"), and *inline* blocks (headline, rich text, image, …) can be dropped
into those slots. The same block definition can be reusable both at the top
level and nested. Nesting is arbitrary depth. Full live-editor support
(add / reorder / delete inside slots, slot-scoped picker, recursive save).

This extends the existing flat model — `page.json` is
`{ layout, title, meta, blocks:[{block,data}] }`, each block rendered
independently — to heterogeneous block-in-block nesting. It mirrors how
`@foreach` loops and `@options` already work (data lives in the block's `data`
bag; markers are emitted by the compiler; the editor round-trips them), so the
top-level `page.json` schema does **not** change.

## Decisions (locked)

1. **Model:** nested block *slots* (block-in-block composition), not CSS
   inline-flow content.
2. **Declaration:** directive-based, mirroring `@defaults` / `@options`.
3. **Depth:** arbitrary recursion (a slot child may itself have slots).
4. **Editor:** full nested editing in v1.
5. **Block organization:** explicit whitelist + optional subfolder *groups*.
   Folders are grouping you reference *in* the whitelist (`group/*`); they are
   **not** auto-bound to slot names (no shared-folder collision).

## Block roles & layout on disk

Two buckets, distinguished by location:

- **Flat blocks** `blocks/x.blade.php` — top-level *content* blocks (today's
  behavior). Adding `@inline` *also* lets them be dropped into slots.
- **Group blocks** `blocks/<group>/x.blade.php` — namespaced, referenced as
  `<group>/x`. Inline-only (never shown in the top-level "Add block" picker).
  The folder name is the group, chosen freely by the author — it is **not** the
  slot name.

A block reference is therefore either `name` or `group/name` (exactly one
optional path segment).

## Directives (compiler)

| Directive | Meaning |
| --- | --- |
| `@inline` | Marks a flat block as nestable. Stripped at compile; read by block discovery. |
| `@slot($body)` | A droppable region. Renders each child block in `$body`; emits editor markers. Unrestricted: accepts any inline-capable block. |
| `@slot($body, ['headline','cards/*'])` | Same, restricted to the named blocks and/or `group/*` globs. |

### Slot compilation

`@slot($body, ['headline','cards/*'])` compiles to:

```php
<div class="bcms-slot" data-slot="body" data-slot-accept="headline,cards/*">
<?php foreach (($body ?? []) as $__c): ?><?= bcms_render_child($__c) ?><?php endforeach; ?>
</div>
```

- `data-slot` — the slot name (the variable name, `body`). Becomes the data key.
- `data-slot-accept` — comma-joined whitelist; **omitted** when unrestricted.
- `bcms_render_child(['block'=>…,'data'=>…])` — renders one nested block's HTML
  (with all its own field/loop/slot/options markers).

The slot name must not collide with any field or loop key in the same block
(same rule loops already have). Documented in AGENTS.md.

`@inline` is matched and stripped in `Compiler::compileString` (like the
`@defaults` / `@options` extraction). It emits no markup; it only signals role
to discovery, which scans the source separately.

## Data model (recursive)

A slot's children are an array of `{block, data}` stored in the parent's `data`
bag under the slot name:

```json
{ "block": "hero", "data": {
    "eyebrow": "…",
    "body": [
      { "block": "headline",   "data": { "text": "Hi" } },
      { "block": "cards/stat", "data": { "value": "12k", "label": "users" } }
    ] } }
```

`page.json`'s top-level shape is unchanged. Slot arrays (`[{block,data},…]`)
are distinguished from loop arrays (`[{field,field},…]`) structurally — by the
DOM marker on serialize (`data-slot` vs `data-loop`) and by the directive on
render.

## Renderer (recursion)

- `Renderer` becomes **base-aware** (`new Renderer($compiler, $BASE)`), and on
  each `render()` registers itself + base as the active render context
  (save/restore the previous context so recursion is re-entrant).
- New `bcms_render_child(array $child): string` (in `page.php`): validates the
  ref, resolves `blocks/<ref>.blade.php`, renders it via the active context's
  renderer with `$child['data']`. Unknown/invalid → `''`.
- **Depth guard:** a render-depth counter in the context; past `BCMS_MAX_DEPTH`
  (10) `bcms_render_child` returns `''`. Prevents infinite recursion from
  hand-crafted cyclic data or a block that nests itself.

`bcms_render_doc` and `/api/block` render through the (now context-setting)
renderer, so `bcms_render_child` is always available during a render pass.

## API & validation

- `GET /api/blocks` → metadata list: `[{name,label,inline,content,group}]`.
  - `content` = appears in the top-level picker (flat block).
  - `inline` = nestable (flat block with `@inline`, or any group block).
  - `group` = subfolder name, or `null` for flat.
  The editor filters: top-level picker shows `content`; a slot picker shows
  blocks accepted by that slot (see below).
- `GET /api/block?name=cards/stat` → renders a fresh default instance; now
  accepts namespaced refs.
- `POST /api/save` → recursively validates nested `{block,data}`: each ref valid
  (`bcms_valid_block_ref`) and its file exists; enforces `BCMS_MAX_DEPTH`.
  Builds the sanitized nested structure (drops unknown keys the same way the
  flat path does).

### Slot acceptance (editor-side)

From a slot's `data-slot` (name) and `data-slot-accept` (csv, possibly absent):

- **Unrestricted** (no `data-slot-accept`): every block where `inline` is true.
- **Restricted:** a block is accepted if its `name` is listed, or its `group`
  matches a `group/*` entry.

The picker is built by filtering the single `/api/blocks` response client-side —
no per-slot endpoint needed.

## Validation / security helpers (`paths.php`, `page.php`)

- New `bcms_valid_block_ref(string $ref): bool` — `^[a-z0-9-]+(/[a-z0-9-]+)?$`.
  One optional segment; no `..`, no leading/trailing/double slash → no path
  traversal. `bcms_block_file` builds `blocks/$ref.blade.php`.
- `bcms_block_names` / discovery globs flat files **and** one subfolder level,
  returning refs (`name`, `group/name`). New metadata helper reads each block's
  source to set `inline` (`@inline` present, or grouped) and `group`.
- `bcms_doc_html_stale` recurses nested blocks so a nested block-template edit
  invalidates the cached `index.html`.
- `bcms_dom_extract` (PHP, migration path) gains a `data-slot` branch for parity
  with the JS serializer (legacy pages have no nested blocks, but keep the
  inverse complete).

## Editor (`editor-src/editor.js` → rebuilt `assets/editor.js`)

- **Targeting (`updateTargets`):** the innermost `[data-block]` under the cursor
  gets the block toolbar (today's `closest('[data-block]')` already does this);
  additionally compute the enclosing `[data-slot]` for the slot affordance.
- **Slot add affordance:**
  - Empty slot → a dashed "Add block" dropzone overlay positioned over the slot
    (reuses the empty-page dropzone styling), in the shadow root (never injected
    into content).
  - Non-empty slot → a small "+" control at the slot edge.
  - Both open a **slot-scoped picker** (filtered per *Slot acceptance*) and
    append the chosen block into the slot.
- **Move / delete / add-after:** already sibling-based; works unchanged for a
  block nested in a slot (slot children are sibling `[data-block]`s). "Add after"
  on a nested block scopes its picker to the enclosing slot.
- **Serialization (recursive):**
  - Extract a `serializeBlock(el)` → `{ block, data }` that folds in `@options`
    (logic currently inline in `serializeBlocks`).
  - `extractData(scope)` gains a `data-slot` branch:
    `out[slotName] = directChildBlocks.map(serializeBlock)`.
  - `serializeBlocks()` iterates **direct children** of the content root (not
    `querySelectorAll('[data-block]')`), so nested blocks aren't double-counted.
- **Options-carrier scoping fix (surfaced by nesting):** `readBlockOptions` /
  the options-button visibility must use the block's *own* carrier — guard with
  `carrier.closest('[data-block]') === block` so a parent without options never
  reads a nested child's `.bcms-options`.
- Rebuild the bundle: `cd cms && npm run build`.

## Demo & docs

- Demo blocks proving the feature end to end:
  - a container block declaring `@slot($body, [...])`,
  - `blocks/<group>/headline.blade.php` and `blocks/<group>/image.blade.php`
    (group/inline), plus a flat block marked `@inline`,
  - a slot child that itself has a slot (proves arbitrary depth).
- A hand-written nested `page.json` to verify: render output, save round-trip
  (serialize → save → identical re-render), depth guard, picker scoping.
- Update `AGENTS.md`: the `@inline` / `@slot` directives, the role/folder/group
  model, the whitelist syntax (names + `group/*`), the no-key-collision rule,
  and the depth limit.

## Files touched

| File | Change |
| --- | --- |
| `cms/engine/Compiler.php` | Extract/strip `@inline`; compile `@slot` → markers + recursive render call |
| `cms/engine/Renderer.php` | Base-aware; set/restore active render context |
| `cms/engine/page.php` | `bcms_render_child` + depth guard; namespaced discovery + metadata; recursive staleness; `data-slot` in `bcms_dom_extract` |
| `cms/engine/paths.php` | `bcms_valid_block_ref` |
| `cms/engine/api.php` | `/api/blocks` metadata; `/api/block` namespaced; `/api/save` recursive validation |
| `cms/app.php` | `new Renderer($compiler, $BASE)` |
| `cms/migrate.php` | Renderer construction parity |
| `cms/editor-src/editor.js` | Slot targeting, picker, add affordance, recursive serialize, options-carrier fix |
| `cms/assets/editor.js` | Rebuilt bundle |
| `blocks/…` | Demo container + group/inline blocks |
| `AGENTS.md` | Document the feature |

## Non-goals / out of scope

- CSS inline-flow embeds inside rich text (custom inline tokens) — explicitly
  not this feature.
- Nested `@foreach` loops (still v1-unsupported; unrelated).
- Drag-and-drop reordering across slots (move is up/down within a slot).

## Testing

- **Render:** hand-written nested `page.json` renders expected HTML; depth guard
  caps a self-nesting block.
- **Round-trip:** load in editor, save unchanged, assert re-rendered HTML equals
  the pre-save render (no data loss across nesting).
- **Editor:** add/reorder/delete nested blocks; slot-scoped picker respects the
  whitelist (names + `group/*`) and unrestricted slots; empty-slot affordance;
  arbitrary depth (slot within a slot child).
- **Security:** `bcms_valid_block_ref` rejects `../`, double slash, deep paths;
  save rejects unknown/oversized-depth blocks.
- **Regression:** existing flat pages and `@foreach` blocks render and save
  unchanged; blocks without options/slots untouched.
