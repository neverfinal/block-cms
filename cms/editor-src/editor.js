/* block-cms live editor (source — bundled to ../public/assets/editor.js by esbuild).
 *
 * All editor UI lives inside the shadow DOM of a single <bcms-editor> custom
 * element appended to <body>. The page content is NEVER touched with editor
 * markup: contextual toolbars and selection outlines are floating overlays
 * positioned over blocks from their bounding rects. This keeps the page's
 * styles and the editor's styles fully isolated, and makes saving pristine.
 *
 * Rich-text fields (@rich) are edited with TipTap (ProseMirror); on save we
 * inline TipTap's clean HTML and drop all editor scaffolding.
 *
 * No native dialogs (no prompt/confirm/alert) — every control is in-DOM.
 */
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import Link from '@tiptap/extension-link';

(function () {
  if (!window.BCMS_EDIT) return;
  if (!document.querySelector('[data-bcms-content]')) return;
  if (customElements.get('bcms-editor')) return;

  var BAR_H = 48;        // height of the top bar
  var TOP_PAD = 96;      // edit-mode body offset: room for the bar + a block toolbar above the first block
  var SIDEBAR_W = 264;   // width of the page-tree sidebar when open

  // The page path drives save + sidebar highlighting. '' = the root/home page
  // (pages/index.html); '/a/b' => 'a/b' (pages/a/b/index.html).
  var slug = location.pathname.replace(/^\/+/, '').replace(/\/+$/, '');

  var CSS_URL = '/assets/editor.css';

  // TipTap extensions: paragraph + inline marks only (matches the toolbar).
  function richExtensions() {
    return [
      StarterKit.configure({
        heading: false, blockquote: false, codeBlock: false, code: false,
        horizontalRule: false, bulletList: false, orderedList: false,
        listItem: false, strike: false
      }),
      Underline,
      Link.configure({ openOnClick: false, autolink: true, linkOnPaste: true })
    ];
  }

  // Remix Icon (https://remixicon.com, MIT) path data, inlined as SVG so the
  // chrome needs no icon font and nothing leaks into the page's document.
  var ICONS = {
    'arrow-up': '<path d="M13.0001 7.82843V20H11.0001V7.82843L5.63614 13.1924L4.22192 11.7782L12.0001 4L19.7783 11.7782L18.3641 13.1924L13.0001 7.82843Z"/>',
    'arrow-down': '<path d="M13.0001 16.1716L18.3641 10.8076L19.7783 12.2218L12.0001 20L4.22192 12.2218L5.63614 10.8076L11.0001 16.1716V4H13.0001V16.1716Z"/>',
    'add': '<path d="M11 11V5H13V11H19V13H13V19H11V13H5V11H11Z"/>',
    'delete': '<path d="M17 6H22V8H20V21C20 21.5523 19.5523 22 19 22H5C4.44772 22 4 21.5523 4 21V8H2V6H7V3C7 2.44772 7.44772 2 8 2H16C16.5523 2 17 2.44772 17 3V6ZM18 8H6V20H18V8ZM9 11H11V17H9V11ZM13 11H15V17H13V11ZM9 4V6H15V4H9Z"/>',
    'link': '<path d="M18.3638 15.5355L16.9496 14.1213L18.3638 12.7071C20.3164 10.7545 20.3164 7.58866 18.3638 5.63604C16.4112 3.68341 13.2453 3.68341 11.2927 5.63604L9.87849 7.05025L8.46428 5.63604L9.87849 4.22182C12.6122 1.48815 17.0443 1.48815 19.778 4.22182C22.5117 6.95549 22.5117 11.3876 19.778 14.1213L18.3638 15.5355ZM15.5353 18.364L14.1211 19.7782C11.3875 22.5118 6.95531 22.5118 4.22164 19.7782C1.48797 17.0445 1.48797 12.6123 4.22164 9.87868L5.63585 8.46446L7.05007 9.87868L5.63585 11.2929C3.68323 13.2455 3.68323 16.4113 5.63585 18.364C7.58847 20.3166 10.7543 20.3166 12.7069 18.364L14.1211 16.9497L15.5353 18.364ZM14.8282 7.75736L16.2425 9.17157L9.17139 16.2426L7.75717 14.8284L14.8282 7.75736Z"/>',
    'bold': '<path d="M8 11H12.5C13.8807 11 15 9.88071 15 8.5C15 7.11929 13.8807 6 12.5 6H8V11ZM18 15.5C18 17.9853 15.9853 20 13.5 20H6V4H12.5C14.9853 4 17 6.01472 17 8.5C17 9.70431 16.5269 10.7981 15.7564 11.6058C17.0979 12.3847 18 13.837 18 15.5ZM8 13V18H13.5C14.8807 18 16 16.8807 16 15.5C16 14.1193 14.8807 13 13.5 13H8Z"/>',
    'italic': '<path d="M15 20H7V18H9.92661L12.0425 6H9V4H17V6H14.0734L11.9575 18H15V20Z"/>',
    'underline': '<path d="M8 3V12C8 14.2091 9.79086 16 12 16C14.2091 16 16 14.2091 16 12V3H18V12C18 15.3137 15.3137 18 12 18C8.68629 18 6 15.3137 6 12V3H8ZM4 20H20V22H4V20Z"/>',
    'save': '<path d="M7 19V13H17V19H19V7.82843L16.1716 5H5V19H7ZM4 3H17L21 7V20C21 20.5523 20.5523 21 20 21H4C3.44772 21 3 20.5523 3 20V4C3 3.44772 3.44772 3 4 3ZM9 15V19H15V15H9Z"/>',
    'logout': '<path d="M5 22C4.44772 22 4 21.5523 4 21V3C4 2.44772 4.44772 2 5 2H19C19.5523 2 20 2.44772 20 3V6H18V4H6V20H18V18H20V21C20 21.5523 19.5523 22 19 22H5ZM18 16V13H11V11H18V8L23 12L18 16Z"/>',
    'close': '<path d="M11.9997 10.5865L16.9495 5.63672L18.3637 7.05093L13.4139 12.0007L18.3637 16.9504L16.9495 18.3646L11.9997 13.4149L7.04996 18.3646L5.63574 16.9504L10.5855 12.0007L5.63574 7.05093L7.04996 5.63672L11.9997 10.5865Z"/>',
    'image': '<path d="M21 15V18H24V20H21V23H19V20H16V18H19V15H21ZM21.0082 3C21.556 3 22 3.44495 22 3.9934V13H20V5H4V18.999L14 9L17 12V14.829L14 11.8284L6.827 19H14V21H2.9918C2.44405 21 2 20.5551 2 20.0066V3.9934C2 3.44476 2.45531 3 2.9918 3H21.0082ZM8 7C9.10457 7 10 7.89543 10 9C10 10.1046 9.10457 11 8 11C6.89543 11 6 10.1046 6 9C6 7.89543 6.89543 7 8 7Z"/>',
    'upload': '<path d="M12 12.5858L16.2426 16.8284L14.8284 18.2426L13 16.415V22H11V16.413L9.17157 18.2426L7.75736 16.8284L12 12.5858ZM12 2C15.5934 2 18.5544 4.70761 18.9541 8.19395C21.2858 8.83154 23 10.9656 23 13.5C23 16.3688 20.8036 18.7246 18.0006 18.9776L18.0009 16.9644C19.6966 16.7214 21 15.2629 21 13.5C21 11.567 19.433 10 17.5 10C17.2912 10 17.0867 10.0183 16.8887 10.054C16.9616 9.7142 17 9.36158 17 9C17 6.23858 14.7614 4 12 4C9.23858 4 7 6.23858 7 9C7 9.36158 7.03838 9.7142 7.11205 10.0533C6.91331 10.0183 6.70879 10 6.5 10C4.567 10 3 11.567 3 13.5C3 15.2003 4.21241 16.6174 5.81986 16.934L6.00005 16.9646L6.00039 18.9776C3.19696 18.7252 1 16.3692 1 13.5C1 10.9656 2.71424 8.83154 5.04648 8.19411C5.44561 4.70761 8.40661 2 12 2Z"/>',
    'menu': '<path d="M3 4H21V6H3V4ZM3 11H21V13H3V11ZM3 18H21V20H3V18Z"/>',
    'folder': '<path d="M4 5V19H20V7H11.5858L9.58579 5H4ZM12.4142 5H21C21.5523 5 22 5.44772 22 6V20C22 20.5523 21.5523 21 21 21H3C2.44772 21 2 20.5523 2 20V4C2 3.44772 2.44772 3 3 3H10.4142L12.4142 5Z"/>',
    'file': '<path d="M21 8V20.9932C21 21.5501 20.5552 22 20.0066 22H3.9934C3.44495 22 3 21.556 3 21.0082V2.9918C3 2.45531 3.45531 2 4.00221 2H14.9968L21 8ZM19 9H14V4H5V20H19V9Z"/>',
    'edit': '<path d="M6.41421 15.89L16.5563 5.74786L15.1421 4.33365L5 14.4758V15.89H6.41421ZM7.24264 17.89H3V13.6473L14.435 2.21233C14.8256 1.8218 15.4587 1.8218 15.8492 2.21233L18.6777 5.04075C19.0682 5.43128 19.0682 6.06444 18.6777 6.45497L7.24264 17.89ZM3 19.89H21V21.89H3V19.89Z"/>',
    'chevron': '<path d="M13.1717 12.0007L8.22192 7.05093L9.63614 5.63672L16.0001 12.0007L9.63614 18.3646L8.22192 16.9504L13.1717 12.0007Z"/>',
    'globe': '<path d="M12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22ZM9.71002 19.6674C8.74743 17.6259 8.15732 15.3742 8.02731 13H4.06189C4.458 16.1765 6.71639 18.7747 9.71002 19.6674ZM10.0307 13C10.1811 15.4388 10.8778 17.7297 12 19.752C13.1222 17.7297 13.8189 15.4388 13.9693 13H10.0307ZM19.9381 13H15.9727C15.8427 15.3742 15.2526 17.6259 14.29 19.6674C17.2836 18.7747 19.542 16.1765 19.9381 13ZM4.06189 11H8.02731C8.15732 8.62577 8.74743 6.37407 9.71002 4.33256C6.71639 5.22533 4.458 7.8235 4.06189 11ZM10.0307 11H13.9693C13.8189 8.56122 13.1222 6.27025 12 4.24799C10.8778 6.27025 10.1811 8.56122 10.0307 11ZM14.29 4.33256C15.2526 6.37407 15.8427 8.62577 15.9727 11H19.9381C19.542 7.8235 17.2836 5.22533 14.29 4.33256Z"/>',
    'settings': '<path d="M6.17071 18C6.58254 16.8348 7.69378 16 9 16C10.3062 16 11.4175 16.8348 11.8293 18H22V20H11.8293C11.4175 21.1652 10.3062 22 9 22C7.69378 22 6.58254 21.1652 6.17071 20H2V18H6.17071ZM12.1707 11C12.5825 9.83481 13.6938 9 15 9C16.3062 9 17.4175 9.83481 17.8293 11H22V13H17.8293C17.4175 14.1652 16.3062 15 15 15C13.6938 15 12.5825 14.1652 12.1707 13H2V11H12.1707ZM6.17071 4C6.58254 2.83481 7.69378 2 9 2C10.3062 2 11.4175 2.83481 11.8293 4H22V6H11.8293C11.4175 7.16519 10.3062 8 9 8C7.69378 8 6.58254 7.16519 6.17071 6H2V4H6.17071ZM9 6C9.55228 6 10 5.55228 10 5C10 4.44772 9.55228 4 9 4C8.44772 4 8 4.44772 8 5C8 5.55228 8.44772 6 9 6ZM15 13C15.5523 13 16 12.5523 16 12C16 11.4477 15.5523 11 15 11C14.4477 11 14 11.4477 14 12C14 12.5523 14.4477 13 15 13ZM9 20C9.55228 20 10 19.5523 10 19C10 18.4477 9.55228 18 9 18C8.44772 18 8 18.4477 8 19C8 19.5523 8.44772 20 9 20Z"/>'
  };
  function icon(name, size) {
    var span = document.createElement('span');
    span.className = 'ic';
    span.innerHTML = '<svg viewBox="0 0 24 24" width="' + (size || 18) + '" height="' +
      (size || 18) + '" fill="currentColor" aria-hidden="true">' + (ICONS[name] || '') + '</svg>';
    return span.firstChild;
  }

  class BcmsEditor extends HTMLElement {
    connectedCallback() {
      if (this._init) return; this._init = true;
      this.contentEl = document.querySelector('[data-bcms-content]');
      this.root = this.attachShadow({ mode: 'open' });
      this.activeBlock = null;
      this.activeItem = null;
      this.clearTimer = 0;
      this.richFields = [];     // { node, editor, rid } for every @rich field
      this.activeRich = null;   // the focused TipTap editor
      this._rid = 0;
      this.treeData = null;     // last /api/pages response
      this.expanded = {};       // folder path -> open? (collapse state)
      this.sidebarOpen = false;

      // Page context the editor can't read off the rendered DOM: the layout name,
      // plus the title/meta the SEO dialog edits. Sent back verbatim on save.
      var pg = window.BCMS_PAGE || {};
      this.layout = pg.layout || 'default';
      this.title = (pg.title != null ? pg.title : document.title) || '';
      this.meta = (pg.meta && typeof pg.meta === 'object') ? pg.meta : {};

      this.buildUI();
      this.buildSidebar();
      this.loadCSS();
      document.body.style.paddingTop = TOP_PAD + 'px';

      var saved = '0';
      try { saved = localStorage.getItem('bcms-sidebar') || '0'; } catch (e) { /* ignore */ }
      this.setSidebar(saved === '1');

      this.bindHover();
      this.initFields(this.contentEl);
      this.updateEmptyState();
    }

    // ---- shadow UI scaffolding -------------------------------------------
    buildUI() {
      var bar = h('div', { class: 'bar' });
      this.sideToggle = btn(null, () => this.toggleSidebar(), 'toggle');
      this.sideToggle.appendChild(icon('menu', 16));
      this.sideToggle.title = 'Pages';
      this.sideToggle.classList.add('bcms-keep');
      bar.appendChild(this.sideToggle);
      bar.appendChild(h('div', { class: 'brand' }, [t('block'), h('span', { class: 'dot' }, '·'), t('cms')]));
      bar.appendChild(h('div', { class: 'spacer' }));
      this.dirtyTag = h('div', { class: 'dirty' }, [h('span', { class: 'dirty__dot' }), t('Unsaved changes')]);
      this.dirtyTag.style.display = 'none';
      bar.appendChild(this.dirtyTag);
      this.status = h('div', { class: 'status' }, '');   // idle = blank; only transient feedback shows
      bar.appendChild(this.status);
      var seo = btn(null, () => this.openSeoDialog(), 'icon');
      seo.appendChild(icon('globe', 16));
      seo.title = 'SEO & meta';
      seo.classList.add('bcms-keep');
      bar.appendChild(seo);
      var add = this.barBtn('add', 'Add block', () => this.openBlockPicker(add, null), 'create');
      add.classList.add('bcms-keep');
      bar.appendChild(add);
      this.saveBtn = this.barBtn('save', 'Save', () => this.save(), 'primary');
      bar.appendChild(this.saveBtn);
      bar.appendChild(this.barBtn('logout', 'Log out', () => { location.href = '/logout'; }));
      this.root.appendChild(bar);

      this.hl = h('div', { class: 'hl' });
      this.root.appendChild(this.hl);

      this.blockBar = this.buildToolbar('block', 'Block', [
        ['arrow-up', 'Move up', () => this.move(this.activeBlock, -1)],
        ['arrow-down', 'Move down', () => this.move(this.activeBlock, 1)],
        ['settings', 'Block options', () => this.openBlockSettings(this.activeBlock)],
        ['add', 'Add block after', (b) => this.addAfterActive(b)],
        ['delete', 'Delete block', (b) => this.confirmPopover(b, 'Delete this block?', () => this.removeNode(this.activeBlock))],
      ]);
      // The options button only applies to blocks whose template declares @options.
      this.optionsBtn = this.blockBar.querySelector('[data-act="settings"]');
      // The tag shows the active block's type (updated per block in reposition).
      this.blockTag = this.blockBar.querySelector('.tag');
      this.itemBar = this.buildToolbar('item', '', [
        ['arrow-up', 'Up', () => this.move(this.activeItem, -1, '.bcms-item')],
        ['arrow-down', 'Down', () => this.move(this.activeItem, 1, '.bcms-item')],
        ['add', 'Add item', () => this.addItemAfter(this.activeItem)],
        ['delete', 'Remove item', () => this.removeNode(this.activeItem)],
      ]);

      // Empty-page affordance: a dashed drop zone drawn over the content area
      // while it has no blocks. It lives in the shadow root (never injected into
      // the page) and opens the block picker, appending the first block.
      this.emptyDrop = h('div', { class: 'emptydrop bcms-keep' });
      var ed = h('div', { class: 'emptydrop__inner' });
      ed.appendChild(icon('add', 24));
      ed.appendChild(h('div', { class: 'emptydrop__title' }, 'This page is empty'));
      ed.appendChild(h('div', { class: 'emptydrop__hint' }, 'Add your first block'));
      this.emptyDrop.appendChild(ed);
      this.emptyDrop.style.display = 'none';
      this.emptyDrop.addEventListener('click', () => this.openBlockPicker(this.emptyDrop, null));
      this.root.appendChild(this.emptyDrop);

      // Floating "add block" control for the hovered slot (a dashed dropzone when
      // the slot is empty, a compact button when it has children). Shadow-DOM only.
      this.slotAdd = h('div', { class: 'slotadd bcms-keep' });
      this.slotAdd.appendChild(icon('add', 18));
      this.slotAdd.appendChild(h('span', { class: 'slotadd__label' }, 'Add block'));
      this.slotAdd.style.display = 'none';
      this.slotAdd.addEventListener('click', () => {
        if (this.activeSlot) this.openSlotPicker(this.activeSlot, null);
      });
      this.root.appendChild(this.slotAdd);
    }

    // ---- unsaved-changes tracking ----------------------------------------
    markDirty() {
      if (this._dirty) return;
      this._dirty = true;
      if (this.dirtyTag) this.dirtyTag.style.display = 'inline-flex';
      if (this._unloadBound) return;
      this._unloadBound = true;
      var self = this;
      window.addEventListener('beforeunload', function (e) {
        if (self._dirty) { e.preventDefault(); e.returnValue = ''; }
      });
    }

    markClean() {
      this._dirty = false;
      if (this.dirtyTag) this.dirtyTag.style.display = 'none';
    }

    // Toggle / position the empty-page drop zone over the content area.
    updateEmptyState() {
      if (!this.emptyDrop) return;
      var empty = !this.contentEl.querySelector('[data-block]');
      this.emptyDrop.style.display = empty ? 'flex' : 'none';
      if (empty) this.placeEmpty();
    }

    placeEmpty() {
      var r = this.contentEl.getBoundingClientRect();
      var s = this.emptyDrop.style;
      s.top = Math.max(BAR_H + 16, r.top) + 'px';
      s.left = (r.left + 16) + 'px';
      s.width = Math.max(120, r.width - 32) + 'px';
    }

    buildToolbar(kind, tag, actions) {
      var bar = h('div', { class: 'toolbar ' + kind });
      if (tag) bar.appendChild(h('div', { class: 'tag' }, tag));
      actions.forEach(([ic, title, fn]) => {
        var b = btn(null, function () { fn(b); }, ic === 'delete' ? 'danger' : '');
        b.appendChild(icon(ic, kind === 'item' ? 15 : 16));
        b.title = title;
        b.setAttribute('data-act', ic);
        b.classList.add('bcms-keep');
        bar.appendChild(b);
      });
      this.root.appendChild(bar);
      return bar;
    }

    barBtn(ic, label, fn, cls) {
      var b = btn(null, fn, cls);
      b.appendChild(icon(ic, 16));
      b.appendChild(h('span', null, label));
      return b;
    }

    loadCSS() {
      fetch(CSS_URL).then(function (r) { return r.text(); }).then((css) => {
        try {
          var sheet = new CSSStyleSheet();
          sheet.replaceSync(css);
          this.root.adoptedStyleSheets = [sheet];
        } catch (e) {
          var style = document.createElement('style');
          style.textContent = css;
          this.root.appendChild(style);
        }
      });
    }

    // ---- page-tree sidebar (create / view / rename / reorder / delete) ----
    buildSidebar() {
      var self = this;
      var aside = h('div', { class: 'sidebar bcms-keep' });
      var head = h('div', { class: 'sidebar__head' });
      head.appendChild(h('div', { class: 'sidebar__title' }, 'Pages'));
      var add = btn(null, function () { self.startNewPage(''); }, 'sidebar__new');
      add.appendChild(icon('add', 15));
      add.title = 'New page';
      head.appendChild(add);
      this.treeEl = h('div', { class: 'sidebar__tree' });
      aside.appendChild(head);
      aside.appendChild(this.treeEl);
      this.root.appendChild(aside);
      this.sidebar = aside;
    }

    toggleSidebar() { this.setSidebar(!this.sidebarOpen); }

    setSidebar(open) {
      this.sidebarOpen = open;
      this.sidebar.classList.toggle('open', open);
      this.sideToggle.classList.toggle('active', open);
      document.body.style.paddingLeft = open ? SIDEBAR_W + 'px' : '';
      try { localStorage.setItem('bcms-sidebar', open ? '1' : '0'); } catch (e) { /* ignore */ }
      if (open && !this.treeData) this.refreshTree();
      this.reposition();
    }

    currentSlug() { return slug; }
    navigateTo(path) { location.href = '/' + path + '?edit=1'; }

    refreshTree() {
      var self = this;
      fetch('/api/pages').then(function (r) { return r.json(); }).then(function (data) {
        self.treeData = data;
        self.renderTree();
      }).catch(function () { self.setStatus('could not load pages'); });
    }

    renderTree() {
      if (!this.treeEl || !this.treeData) return;
      this.treeEl.innerHTML = '';
      var rootRow = this.makeRow(
        { name: 'Home', path: '', hasPage: this.treeData.root, children: this.treeData.children },
        0, { isRoot: true }
      );
      this.treeEl.appendChild(rootRow);
      var wrap = h('div', { class: 'tree-kids' });
      this.renderNodes(wrap, this.treeData.children, 1);
      this.treeEl.appendChild(wrap);
      if (!this.treeData.children.length) {
        wrap.appendChild(h('div', { class: 'tree-empty' }, 'No other pages yet. Use + to add one.'));
      }
    }

    renderNodes(container, nodes, depth) {
      var self = this;
      nodes.forEach(function (node) {
        var hasKids = !!(node.children && node.children.length);
        var open = self.expanded[node.path] !== false;   // default open
        var row = self.makeRow(node, depth, {
          hasKids: hasKids, open: open,
          onToggle: function () {
            self.expanded[node.path] = !(self.expanded[node.path] !== false);
            self.renderTree();
          }
        });
        container.appendChild(row);
        if (hasKids) {
          var wrap = h('div', { class: 'tree-kids' });
          wrap.style.display = open ? '' : 'none';
          self.renderNodes(wrap, node.children, depth + 1);
          container.appendChild(wrap);
        }
      });
    }

    makeRow(node, depth, opts) {
      opts = opts || {};
      var self = this;
      var row = h('div', { class: 'tree-row' });
      row.style.paddingLeft = (10 + depth * 15) + 'px';
      if (node.path === this.currentSlug()) row.classList.add('current');

      var chev = h('span', { class: 'tree-chev' });
      if (opts.hasKids) {
        chev.className = 'tree-chev has bcms-keep' + (opts.open ? ' open' : '');
        chev.appendChild(icon('chevron', 14));
        chev.addEventListener('click', function (e) { e.stopPropagation(); if (opts.onToggle) opts.onToggle(); });
      }
      row.appendChild(chev);
      row.appendChild(node.hasPage ? icon('file', 15) : icon('folder', 15));

      var label = h('span', { class: 'tree-label' }, opts.isRoot ? 'Home' : node.name);
      row.appendChild(label);

      var actions = h('span', { class: 'tree-actions' });
      actions.appendChild(this.miniBtn('add', 'New child page', function () { self.startNewPage(node.path); }));
      if (!opts.isRoot) {
        actions.appendChild(this.miniBtn('arrow-up', 'Move up', function () { self.reorderNode(node, -1); }));
        actions.appendChild(this.miniBtn('arrow-down', 'Move down', function () { self.reorderNode(node, 1); }));
        actions.appendChild(this.miniBtn('edit', 'Rename', function () { self.renameNode(node, label); }));
        actions.appendChild(this.miniBtn('delete', 'Delete', function (e) { self.deleteNode(node, e.currentTarget); }, 'danger'));
      }
      row.appendChild(actions);

      if (node.hasPage) {
        row.classList.add('is-page');
        label.addEventListener('click', function () { self.navigateTo(node.path); });
      } else if (opts.hasKids) {
        label.style.cursor = 'pointer';
        label.addEventListener('click', function () { if (opts.onToggle) opts.onToggle(); });
      }
      return row;
    }

    miniBtn(ic, title, fn, cls) {
      var b = h('button', { class: 'mini' + (cls ? ' ' + cls : '') });
      b.appendChild(icon(ic, 13));
      b.title = title;
      b.classList.add('bcms-keep');
      b.addEventListener('click', function (e) { e.stopPropagation(); fn(e); });
      return b;
    }

    // Locate a node / its sibling list inside the cached tree (for reordering).
    nodeAt(path) {
      if (!this.treeData) return null;
      var segs = path.split('/'), list = this.treeData.children, found = null;
      for (var i = 0; i < segs.length; i++) {
        var p = segs.slice(0, i + 1).join('/');
        found = null;
        for (var j = 0; j < list.length; j++) { if (list[j].path === p) { found = list[j]; break; } }
        if (!found) return null;
        list = found.children || [];
      }
      return found;
    }

    siblingList(path) {
      var parentPath = path.indexOf('/') === -1 ? '' : path.slice(0, path.lastIndexOf('/'));
      var parent = parentPath === '' ? null : this.nodeAt(parentPath);
      var list = parentPath === '' ? this.treeData.children : (parent ? parent.children : []);
      return { parentPath: parentPath, list: list };
    }

    reorderNode(node, dir) {
      var self = this;
      var s = this.siblingList(node.path);
      var idx = -1;
      for (var i = 0; i < s.list.length; i++) { if (s.list[i].path === node.path) { idx = i; break; } }
      var j = idx + dir;
      if (idx < 0 || j < 0 || j >= s.list.length) return;
      var tmp = s.list[idx]; s.list[idx] = s.list[j]; s.list[j] = tmp;
      this.renderTree();   // optimistic; the server just persists the new order
      var names = s.list.map(function (n) { return n.name; });
      var fd = new FormData(); fd.append('parent', s.parentPath); fd.append('order', names.join('\n'));
      fetch('/api/page/order', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (jr) { if (!jr.ok) self.refreshTree(); })
        .catch(function () { self.refreshTree(); });
    }

    startNewPage(parentPath) {
      var self = this;
      var nameInput = input('page-name', '');
      var field = h('div', { class: 'field' });
      field.appendChild(h('label', null, parentPath ? 'New page under /' + parentPath : 'New top-level page'));
      field.appendChild(nameInput);
      field.appendChild(h('div', { class: 'field__hint' }, 'Lowercase letters, numbers and dashes.'));
      var body = h('div', { class: 'stack' });
      body.appendChild(field);
      this.openDialog({
        title: 'New page', icon: 'file', body: body, applyLabel: 'Create',
        onApply: function () {
          var name = nameInput.value.trim().toLowerCase();
          if (!/^[a-z0-9-]+$/.test(name)) { self.setStatus('invalid page name'); return; }
          var full = parentPath ? parentPath + '/' + name : name;
          var fd = new FormData(); fd.append('slug', full);
          fetch('/api/page', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (jr) {
            if (jr.url) location.href = jr.url; else self.setStatus(jr.error || 'create error');
          }).catch(function () { self.setStatus('could not create page — connection error'); });
        }
      });
      setTimeout(function () { nameInput.focus(); }, 40);
    }

    renameNode(node, anchor) {
      var self = this;
      this.inputPopover(anchor, 'new name', node.name, function (val) {
        var name = (val || '').trim().toLowerCase();
        if (name === node.name) return;
        if (!/^[a-z0-9-]+$/.test(name)) { self.setStatus('invalid name'); return; }
        var parentPath = node.path.indexOf('/') === -1 ? '' : node.path.slice(0, node.path.lastIndexOf('/'));
        var to = parentPath ? parentPath + '/' + name : name;
        var fd = new FormData(); fd.append('from', node.path); fd.append('to', to);
        fetch('/api/page/move', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (jr) {
          if (jr.error) { self.setStatus(jr.error); return; }
          var cur = self.currentSlug();
          if (cur === node.path || cur.indexOf(node.path + '/') === 0) location.href = jr.url || ('/' + to + '?edit=1');
          else self.refreshTree();
        }).catch(function () { self.setStatus('could not rename — connection error'); });
      });
    }

    deleteNode(node, anchor) {
      var self = this;
      var hasKids = node.children && node.children.length;
      var msg = hasKids ? 'Delete this page? Its sub-pages are kept.' : 'Delete this page?';
      this.confirmPopover(anchor, msg, function () {
        var fd = new FormData(); fd.append('slug', node.path);
        fetch('/api/page/delete', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (jr) {
          if (jr.error) { self.setStatus(jr.error); return; }
          if (self.currentSlug() === node.path) location.href = '/?edit=1';
          else self.refreshTree();
        }).catch(function () { self.setStatus('could not delete — connection error'); });
      });
    }

    // ---- hover targeting (overlays follow the cursor's block/item) -------
    bindHover() {
      var raf = 0;
      var onMove = (e) => {
        this._mx = e.clientX; this._my = e.clientY;
        if (!raf) raf = requestAnimationFrame(() => { raf = 0; this.updateTargets(); });
      };
      document.addEventListener('pointermove', onMove, { passive: true });
      var rep = () => this.reposition();
      window.addEventListener('scroll', rep, { passive: true });
      window.addEventListener('resize', rep);
      document.addEventListener('pointerdown', (e) => {
        var path = e.composedPath();
        if (path.some((n) => n.classList && (n.classList.contains('floater') || n.classList.contains('bcms-keep')))) return;
        this.closeFloaters();
        this.maybeHideRichBar(path);
      });
    }

    updateTargets() {
      var el = document.elementFromPoint(this._mx, this._my);
      if (!el) return;
      if (el === this || this.contains(el)) return;          // pointer is over our own overlay → keep state
      var block = el.closest('[data-block]');
      var item = el.closest('.bcms-item');
      if (item && !(item.parentElement && item.parentElement.matches('[data-loop]'))) item = null;
      // Keep the slot sticky: when the cursor leaves the slot's box but is still
      // inside the block that owns it (e.g. the padding band where the "add block"
      // area sits), retain it so moving toward that area doesn't hide it.
      var sl = el.closest('[data-slot]');
      if (sl) this.activeSlot = sl;
      else if (!(block && this.activeSlot && block.contains(this.activeSlot))) this.activeSlot = null;
      // Sticky-to-descendant while reaching for a nested block's floating toolbar:
      // the toolbar sits above the block, so moving up to it crosses the parent. If
      // the cursor left the active (deeper) block onto one of its ancestors but is
      // still in the corridor up to the toolbar, keep the deeper block selected so a
      // delete/move hits it, not the parent.
      if (block && this.activeBlock && block !== this.activeBlock &&
          block.contains(this.activeBlock) && document.contains(this.activeBlock) &&
          this.blockBar.classList.contains('show') && this.inBarReach()) {
        block = this.activeBlock;
        item = this.activeItem;
      }
      if (!block) { this.scheduleClear(); return; }
      if (this.clearTimer) { clearTimeout(this.clearTimer); this.clearTimer = 0; }
      this.setActive(block, item);
    }

    // Is the pointer in the corridor between the active block and its floating
    // toolbar (the area you cross when reaching up to click a toolbar button)?
    inBarReach() {
      var ab = this.activeBlock;
      if (!ab || !document.contains(ab)) return false;
      var br = this.blockBar.getBoundingClientRect();
      var ar = ab.getBoundingClientRect();
      var x = this._mx, y = this._my;
      return x >= br.left - 8 && x <= br.right + 8 && y >= br.top - 4 && y <= ar.top + 8;
    }

    // A block's display name from its ref: last path segment, de-slugged, title-cased
    // ('image-text' -> 'Image Text', 'content/headline' -> 'Headline').
    blockLabel(ref) {
      ref = ref || 'block';
      var last = ref.indexOf('/') >= 0 ? ref.slice(ref.lastIndexOf('/') + 1) : ref;
      return last.replace(/-/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    scheduleClear() {
      if (this.clearTimer) return;
      this.clearTimer = setTimeout(() => {
        this.clearTimer = 0;
        this.setActive(null, null);
      }, 160);
    }

    setActive(block, item) {
      if (block === null) this.activeSlot = null;
      this.activeBlock = block;
      this.activeItem = item;
      this.reposition();
    }

    reposition() {
      var block = this.activeBlock, item = this.activeItem;
      if (block && document.contains(block)) {
        place(this.blockBar, block.getBoundingClientRect());
        this.blockBar.classList.add('show');
        if (this.blockTag) this.blockTag.textContent = this.blockLabel(block.getAttribute('data-block'));
        if (this.optionsBtn) this.optionsBtn.style.display = (this.readBlockOptions(block) || []).length ? '' : 'none';
        if (!item) { this.outline(block.getBoundingClientRect(), 'block'); }
      } else {
        this.blockBar.classList.remove('show');
      }
      if (item && document.contains(item)) {
        place(this.itemBar, item.getBoundingClientRect());
        this.itemBar.classList.add('show');
        this.outline(item.getBoundingClientRect(), 'item');
      } else {
        this.itemBar.classList.remove('show');
      }
      if (this.slotAdd) {
        var slot = this.activeSlot;
        if (slot && document.contains(slot)) {
          var sr = slot.getBoundingClientRect();
          var empty = !slot.querySelector(':scope > [data-block]');
          this.slotAdd.classList.toggle('empty', empty);
          this.slotAdd.style.display = 'inline-flex';
          // Always a full-width drop area over the slot: an empty slot fills its
          // whole height; a populated slot gets a band just below its last block.
          this.slotAdd.style.width = Math.max(120, sr.width - 16) + 'px';
          this.slotAdd.style.left = (sr.left + 8) + 'px';
          this.slotAdd.style.top = empty
            ? Math.max(BAR_H + 16, sr.top + 8) + 'px'
            : Math.max(BAR_H + 16, sr.bottom + 6) + 'px';
        } else {
          this.slotAdd.style.display = 'none';
        }
      }
      if (!block) this.hl.classList.remove('show');
      if (this.emptyDrop && this.emptyDrop.style.display !== 'none') this.placeEmpty();
    }

    outline(rect, cls) {
      var s = this.hl.style;
      s.top = rect.top + 'px'; s.left = rect.left + 'px';
      s.width = rect.width + 'px'; s.height = rect.height + 'px';
      this.hl.className = 'hl show ' + cls;
    }

    // ---- field editing (light DOM gets only contenteditable, removed on save) ---
    initFields(root) {
      qa('[data-type]', root, true).forEach((node) => {
        if (node.__bcms) return; node.__bcms = true;
        var type = node.getAttribute('data-type');
        if (type === 'text') this.setupText(node);
        else if (type === 'rich') this.setupRich(node);
        else if (type === 'image') this.setupImage(node);
        else if (type === 'link') this.setupLink(node);
      });
    }

    setupText(node) {
      node.setAttribute('contenteditable', 'true');
      node.addEventListener('input', () => this.markDirty());
      node.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); node.blur(); }
      });
    }

    // Rich text via TipTap. The editor mounts on the field; on save we inline
    // editor.getHTML() into a clone (keyed by data-bcms-rid) and strip scaffolding.
    setupRich(node) {
      var self = this;
      node.setAttribute('data-bcms-rid', String(this._rid++));
      var html = node.innerHTML;   // capture the field's current content for TipTap
      node.innerHTML = '';         // clear it so TipTap's view is the only child (no duplicate)
      var editor = new Editor({
        element: node,
        content: html,
        extensions: richExtensions(),
        onFocus: function (o) { self.activeRich = o.editor; },
        onSelectionUpdate: function (o) { self.onRichSelection(o.editor); },
        onUpdate: function () { self.markDirty(); }
      });
      editor.view.dom.style.outline = 'none';
      editor.view.dom.style.whiteSpace = 'pre-wrap';
      this.richFields.push({ node: node, editor: editor, rid: node.getAttribute('data-bcms-rid') });
    }

    setupImage(node) {
      node.style.cursor = 'pointer';
      node.addEventListener('click', () => this.openImageDialog(node));
    }

    // Reusable modal dialog (backdrop + centered panel), fully in the shadow DOM.
    openDialog(opts) {
      this.closeFloaters();
      var backdrop = h('div', { class: 'backdrop bcms-keep' });
      var dlg = h('div', { class: 'dialog' });

      var head = h('div', { class: 'dialog__head' });
      var title = h('div', { class: 'dialog__title' });
      if (opts.icon) title.appendChild(icon(opts.icon, 18));
      title.appendChild(h('span', null, opts.title || ''));
      var x = btn(null, close, 'dialog__close');
      x.appendChild(icon('close', 18));
      head.appendChild(title); head.appendChild(x);

      var bodyWrap = h('div', { class: 'dialog__body' });
      if (opts.body) bodyWrap.appendChild(opts.body);

      var foot = h('div', { class: 'dialog__foot' });
      foot.appendChild(btn('Cancel', close, 'ghost'));
      foot.appendChild(btn(opts.applyLabel || 'Apply', apply, 'primary'));

      dlg.appendChild(head); dlg.appendChild(bodyWrap); dlg.appendChild(foot);
      backdrop.appendChild(dlg);
      this.root.appendChild(backdrop);
      requestAnimationFrame(function () { backdrop.classList.add('show'); });

      backdrop.addEventListener('mousedown', function (e) { if (e.target === backdrop) close(); });
      document.addEventListener('keydown', onKey);

      function apply() { if (opts.onApply) opts.onApply(); close(); }
      function close() {
        document.removeEventListener('keydown', onKey);
        backdrop.classList.remove('show');
        setTimeout(function () { backdrop.remove(); }, 150);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(); }
        else if (e.key === 'Enter' && (e.metaKey || e.ctrlKey)) { e.preventDefault(); apply(); }
      }
      return { close: close };
    }

    openImageDialog(node) {
      var self = this;
      var chosen = node.getAttribute('src') || '';

      var zone = h('div', { class: 'dropzone' });
      var preview = h('img', { class: 'dropzone__preview', alt: '' });
      var ph = h('div', { class: 'dropzone__ph' });
      ph.appendChild(icon('upload', 30));
      ph.appendChild(h('div', { class: 'dropzone__hint' }, 'Click or drop an image to upload'));
      zone.appendChild(preview); zone.appendChild(ph);
      function paint() {
        var has = !!chosen;
        preview.style.display = has ? 'block' : 'none';
        ph.style.display = has ? 'none' : 'flex';
        if (has) preview.src = chosen;
      }
      paint();

      function pick(file) {
        if (!file) return;
        zone.classList.add('busy');
        self.uploadFile(file).then(function (url) {
          zone.classList.remove('busy');
          if (url) { chosen = url; paint(); }
        });
      }
      zone.addEventListener('click', function () {
        var inp = document.createElement('input');
        inp.type = 'file'; inp.accept = 'image/*';
        inp.addEventListener('change', function () { pick(inp.files[0]); });
        inp.click();
      });
      ['dragover', 'dragenter'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('drag'); });
      });
      ['dragleave', 'dragend'].forEach(function (ev) {
        zone.addEventListener(ev, function () { zone.classList.remove('drag'); });
      });
      zone.addEventListener('drop', function (e) {
        e.preventDefault(); zone.classList.remove('drag');
        pick(e.dataTransfer && e.dataTransfer.files[0]);
      });

      var alt = h('textarea', { rows: '2', placeholder: 'Describe this image for screen readers…' });
      alt.value = node.getAttribute('alt') || '';
      var field = h('div', { class: 'field' });
      field.appendChild(h('label', null, 'Alt text'));
      field.appendChild(alt);
      field.appendChild(h('div', { class: 'field__hint' }, 'Leave empty only if the image is purely decorative.'));

      var body = h('div', { class: 'stack' });
      body.appendChild(zone);
      body.appendChild(field);

      this.openDialog({
        title: 'Image', icon: 'image', body: body, applyLabel: 'Apply',
        onApply: function () {
          if (chosen) node.setAttribute('src', chosen);
          node.setAttribute('alt', alt.value.trim());
          self.markDirty();
        }
      });
    }

    // ---- per-block options (declared with @options in the block template) ---
    // A block whose template declares @options renders, on its root element, a
    // data-opt-<key> attribute per option (the current value — a CSS hook and the
    // value the editor reads back on save) and a hidden JSON <script
    // class="bcms-options"> carrying the option schema (label/type/choices). The
    // schema stays authoritative in the template and is never persisted; only the
    // values round-trip, in the block's data bag alongside its content fields.
    readBlockOptions(block) {
      if (!block) return null;
      var carriers = block.querySelectorAll('.bcms-options');
      for (var i = 0; i < carriers.length; i++) {
        if (carriers[i].closest('[data-block]') === block) {
          try { return JSON.parse(carriers[i].textContent || '{}').schema || []; }
          catch (e) { return []; }
        }
      }
      return null;
    }

    // Current value of one option, read from its data-opt-<key> attribute and
    // coerced to the option's type (checkbox -> bool, number -> number).
    optionValue(block, opt) {
      var raw = block.getAttribute('data-opt-' + opt.key);
      if (raw == null) raw = (opt.default != null ? String(opt.default) : '');
      if (opt.type === 'checkbox') return raw === 'true' || raw === '1';
      if (opt.type === 'number') { var n = parseFloat(raw); return isNaN(n) ? (opt.default != null ? opt.default : 0) : n; }
      return raw;
    }

    setOptionValue(block, opt, val) {
      block.setAttribute('data-opt-' + opt.key, opt.type === 'checkbox' ? (val ? 'true' : 'false') : String(val));
    }

    // Shared labelled-field builder used by the options and SEO dialogs.
    field(label, control, hint) {
      var f = h('div', { class: 'field' });
      f.appendChild(h('label', null, label));
      if (control) f.appendChild(control);
      if (hint) f.appendChild(h('div', { class: 'field__hint' }, hint));
      return f;
    }

    // Settings dialog for a block's @options. Applying writes each value to the
    // live data-opt-<key> attribute, so presentational options (styled via CSS
    // attribute selectors in the block) preview immediately; any option a template
    // also reads in PHP takes effect on the next save + render.
    openBlockSettings(block) {
      var self = this;
      var schema = this.readBlockOptions(block);
      if (!schema || !schema.length) return;

      var body = h('div', { class: 'stack' });
      var controls = [];
      schema.forEach(function (opt) {
        if (!opt || !opt.key) return;
        var cur = self.optionValue(block, opt);

        if (opt.type === 'checkbox') {
          var cb = h('input', { type: 'checkbox' });
          cb.checked = !!cur;
          var row = h('label', { class: 'check' });
          row.appendChild(cb);
          row.appendChild(h('span', null, opt.label || opt.key));
          if (opt.hint) row.title = opt.hint;
          body.appendChild(row);
          controls.push({ opt: opt, get: function () { return cb.checked; } });
          return;
        }

        var control;
        if (opt.type === 'select') {
          control = h('select');
          var choices = opt.choices || {};
          Object.keys(choices).forEach(function (k) {
            var o = h('option', { value: k }, String(choices[k]));
            if (String(cur) === k) o.setAttribute('selected', 'selected');
            control.appendChild(o);
          });
        } else if (opt.type === 'number') {
          control = h('input', { type: 'number' });
          if (opt.min != null) control.setAttribute('min', opt.min);
          if (opt.max != null) control.setAttribute('max', opt.max);
          if (opt.step != null) control.setAttribute('step', opt.step);
          control.value = cur;
        } else {
          control = input(opt.placeholder || '', String(cur));
        }
        body.appendChild(self.field(opt.label || opt.key, control, opt.hint));
        controls.push({ opt: opt, get: function () { return control.value; } });
      });

      this.openDialog({
        title: 'Block options', icon: 'settings', body: body, applyLabel: 'Apply',
        onApply: function () {
          controls.forEach(function (c) { self.setOptionValue(block, c.opt, c.get()); });
          self.markDirty();
        }
      });
    }

    // ---- page meta / SEO --------------------------------------------------
    // Meta is stored as page data (this.meta), keyed by logical name
    // ('description', 'canonical', 'og:title', 'og:image', 'robots', ...). The
    // server injects the matching tags into <head> on render. Setting an empty
    // value removes the key.
    metaValue(key) { return this.meta[key] || ''; }

    metaSetKey(key, value) {
      value = (value || '').trim();
      if (value) this.meta[key] = value;
      else delete this.meta[key];
    }

    openSeoDialog() {
      var self = this;

      function makeField(label, control, hint) { return self.field(label, control, hint); }
      function area(value, placeholder, rows) {
        var ta = h('textarea', { rows: String(rows || 2), placeholder: placeholder || '' });
        ta.value = value || '';
        return ta;
      }

      // Pre-fill every control from the stored page meta.
      var titleIn = input('Page title', self.title || '');
      var descIn = area(self.metaValue('description'), 'A short summary shown in search results.', 3);
      var canonIn = input('https://example.com/page', self.metaValue('canonical'));
      var ogTitleIn = input('Defaults to the page title', self.metaValue('og:title'));
      var ogDescIn = area(self.metaValue('og:description'), 'Defaults to the meta description.', 2);

      // og:image reuses the image dropzone UX (click/drag to upload, with preview).
      var ogImage = self.metaValue('og:image');
      var zone = h('div', { class: 'dropzone' });
      var preview = h('img', { class: 'dropzone__preview', alt: '' });
      var ph = h('div', { class: 'dropzone__ph' });
      ph.appendChild(icon('upload', 30));
      ph.appendChild(h('div', { class: 'dropzone__hint' }, 'Click or drop an image to upload'));
      zone.appendChild(preview); zone.appendChild(ph);
      function paint() {
        var has = !!ogImage;
        preview.style.display = has ? 'block' : 'none';
        ph.style.display = has ? 'none' : 'flex';
        if (has) preview.src = ogImage;
      }
      paint();
      function pick(file) {
        if (!file) return;
        zone.classList.add('busy');
        self.uploadFile(file).then(function (url) {
          zone.classList.remove('busy');
          if (url) { ogImage = url; paint(); }
        });
      }
      zone.addEventListener('click', function () {
        var inp = document.createElement('input');
        inp.type = 'file'; inp.accept = 'image/*';
        inp.addEventListener('change', function () { pick(inp.files[0]); });
        inp.click();
      });
      ['dragover', 'dragenter'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('drag'); });
      });
      ['dragleave', 'dragend'].forEach(function (ev) {
        zone.addEventListener(ev, function () { zone.classList.remove('drag'); });
      });
      zone.addEventListener('drop', function (e) {
        e.preventDefault(); zone.classList.remove('drag');
        pick(e.dataTransfer && e.dataTransfer.files[0]);
      });
      var ogImageField = makeField('Social image', zone, 'Shown when the page is shared (og:image).');

      // Search visibility: a checkbox toggling the robots noindex tag.
      var noindex = /noindex/i.test(self.metaValue('robots'));
      var check = h('input', { type: 'checkbox' });
      check.checked = noindex;
      var toggle = h('label', { class: 'check' });
      toggle.appendChild(check);
      toggle.appendChild(h('span', null, 'Discourage search engines from indexing this page'));

      var body = h('div', { class: 'stack' });
      body.appendChild(makeField('Page title', titleIn, 'Shown in the browser tab and search results.'));
      body.appendChild(makeField('Meta description', descIn));
      body.appendChild(makeField('Canonical URL', canonIn, 'Optional. Leave empty to remove it.'));
      body.appendChild(makeField('Social title', ogTitleIn));
      body.appendChild(makeField('Social description', ogDescIn));
      body.appendChild(ogImageField);
      body.appendChild(toggle);

      this.openDialog({
        title: 'SEO & meta', icon: 'globe', body: body, applyLabel: 'Apply',
        onApply: function () {
          self.title = titleIn.value.trim();
          document.title = self.title;   // keep the live tab title in sync

          self.metaSetKey('description', descIn.value);
          self.metaSetKey('canonical', canonIn.value);
          self.metaSetKey('og:title', ogTitleIn.value);
          self.metaSetKey('og:description', ogDescIn.value);
          self.metaSetKey('og:image', ogImage);
          self.metaSetKey('robots', check.checked ? 'noindex, nofollow' : '');
          self.markDirty();
        }
      });
      setTimeout(function () { titleIn.focus(); }, 40);
    }

    setupLink(node) {
      node.classList.add('bcms-keep');
      node.addEventListener('click', (e) => {
        e.preventDefault();
        this.closeFloaters();
        var pop = this.floater('popover');
        var tx = input('Link text', node.textContent);
        var ur = input('https://...', node.getAttribute('href') || '');
        pop.appendChild(tx); pop.appendChild(ur);
        pop.appendChild(btn('Apply', () => {
          node.textContent = tx.value;
          node.setAttribute('href', ur.value);
          this.markDirty();
          this.closeFloaters();
        }, 'primary'));
        this.root.appendChild(pop);
        placeBelowRect(pop, node.getBoundingClientRect());
        tx.focus(); tx.select();
      });
    }

    // ---- rich-text floating bar (drives the active TipTap editor) --------
    ensureRichBar() {
      if (this.richBar) return this.richBar;
      var self = this;
      var bar = this.floater('richbar');

      function markBtn(name, run) {
        var b = h('button');
        b.appendChild(icon(name, 17));
        b.title = name;
        b.setAttribute('data-mark', name);
        b.classList.add('bcms-keep');
        b.addEventListener('mousedown', function (e) {
          e.preventDefault();
          if (!self.activeRich) return;
          run(self.activeRich.chain().focus()).run();
          self.updateRichState();
        });
        return b;
      }
      bar.appendChild(markBtn('bold', function (c) { return c.toggleBold(); }));
      bar.appendChild(markBtn('italic', function (c) { return c.toggleItalic(); }));
      bar.appendChild(markBtn('underline', function (c) { return c.toggleUnderline(); }));

      var link = h('button');
      link.appendChild(icon('link', 17));
      link.title = 'Add link';
      link.setAttribute('data-mark', 'link');
      link.classList.add('bcms-keep');
      link.addEventListener('mousedown', function (e) {
        e.preventDefault();
        var ed = self.activeRich;
        if (!ed) return;
        var prev = ed.getAttributes('link').href || '';
        self.inputPopover(link, 'https://...', prev, function (url) {
          var chain = ed.chain().focus().extendMarkRange('link');
          if (url) chain.setLink({ href: url }).run();
          else chain.unsetLink().run();
          self.updateRichState();
        });
      });
      bar.appendChild(link);

      bar.style.display = 'none';
      this.root.appendChild(bar);
      this.richBar = bar;
      return bar;
    }

    onRichSelection(editor) {
      this.activeRich = editor;
      if (editor.state.selection.empty) { this.hideRichBar(); return; }
      this.showRichBar();
    }

    showRichBar() {
      var bar = this.ensureRichBar();
      var sel = window.getSelection();
      if (!sel || !sel.rangeCount) { this.hideRichBar(); return; }
      var r = sel.getRangeAt(0).getBoundingClientRect();
      if (!r.width && !r.height) { this.hideRichBar(); return; }
      bar.style.display = 'flex';
      bar.style.top = Math.max(BAR_H + 4, r.top - 44) + 'px';
      bar.style.left = Math.max(8, r.left) + 'px';
      this.updateRichState();
    }

    updateRichState() {
      var ed = this.activeRich, bar = this.richBar;
      if (!ed || !bar) return;
      ['bold', 'italic', 'underline', 'link'].forEach(function (m) {
        var b = bar.querySelector('button[data-mark="' + m + '"]');
        if (b) b.classList.toggle('is-active', ed.isActive(m));
      });
    }

    hideRichBar() { if (this.richBar) this.richBar.style.display = 'none'; }
    maybeHideRichBar(path) {
      if (!this.richBar) return;
      if (path.some((n) => n.classList && (n.classList.contains('floater') || n.classList.contains('bcms-keep')))) return;
      if (path.some((n) => n.getAttribute && n.getAttribute('data-type') === 'rich')) return;
      this.hideRichBar();
    }

    // ---- reusable in-DOM popovers (replace prompt/confirm) ----------------
    inputPopover(anchor, placeholder, value, onApply) {
      this.closeFloaters();
      var pop = this.floater('popover');
      var inp = input(placeholder, value || '');
      pop.appendChild(inp);
      var apply = () => { var v = inp.value; this.closeFloaters(); onApply(v); };
      pop.appendChild(btn('Apply', apply, 'primary'));
      inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
      this.root.appendChild(pop);
      placeBelowRect(pop, anchorRect(anchor));
      inp.focus();
    }

    confirmPopover(anchor, msg, onYes) {
      this.closeFloaters();
      var pop = this.floater('popover');
      pop.appendChild(h('div', { class: 'msg' }, msg));
      var row = h('div', { class: 'row' });
      row.appendChild(btn('Delete', () => { this.closeFloaters(); onYes(); }, 'danger'));
      row.appendChild(btn('Cancel', () => this.closeFloaters()));
      pop.appendChild(row);
      this.root.appendChild(pop);
      placeBelowRect(pop, anchorRect(anchor));
    }

    // ---- add block (in-DOM menu) -----------------------------------------
    openBlockPicker(anchor, after) {
      this.closeFloaters();
      this.setStatus('loading blocks…');
      fetch('/api/blocks').then((r) => r.json()).then((list) => {
        this.setStatus('');
        var menu = this.floater('menu');
        menu.appendChild(h('div', { class: 'menu-head' }, 'Add a block'));
        if (!list.length) menu.appendChild(h('div', { class: 'empty' }, 'No blocks defined in blocks/.'));
        list.forEach((b) => {
          menu.appendChild(btn(b.label, () => { this.insertBlock(b.name, after); this.closeFloaters(); }));
        });
        this.root.appendChild(menu);
        placeBelowRect(menu, anchorRect(anchor));
      }).catch(() => this.setStatus('could not load blocks'));
    }

    // Block picker scoped to one slot: only inline-capable blocks the slot accepts
    // (its data-slot-accept whitelist of names + group/* globs, or any inline block
    // when unrestricted). Inserts the chosen block into the slot (after `after`).
    openSlotPicker(slot, after) {
      this.closeFloaters();
      var name = slot.getAttribute('data-slot');
      var acc = slot.getAttribute('data-slot-accept');
      var accept = acc ? acc.split(',') : null;
      this.setStatus('loading blocks…');
      fetch('/api/blocks').then((r) => r.json()).then((list) => {
        this.setStatus('');
        var cands = list.filter(function (b) {
          if (!b.inline) return false;
          if (!accept) return true;
          return accept.some(function (a) {
            if (a === b.name) return true;
            return a.slice(-2) === '/*' && b.group === a.slice(0, -2);
          });
        });
        var menu = this.floater('menu');
        menu.appendChild(h('div', { class: 'menu-head' }, 'Add to ' + name));
        if (!cands.length) menu.appendChild(h('div', { class: 'empty' }, 'No blocks allowed here.'));
        cands.forEach((b) => {
          menu.appendChild(btn(b.label, () => { this.insertBlockInto(slot, b.name, after); this.closeFloaters(); }));
        });
        this.root.appendChild(menu);
        placeBelowRect(menu, anchorRect(this.slotAdd && this.slotAdd.style.display !== 'none' ? this.slotAdd : slot));
      }).catch(() => this.setStatus('could not load blocks'));
    }

    insertBlockInto(slot, name, after) {
      this.setStatus('adding…');
      fetch('/api/block?name=' + encodeURIComponent(name)).then((r) => r.json()).then((res) => {
        if (!res.html) { this.setStatus(res.error || 'block not found'); return; }
        var wrap = document.createElement('div');
        wrap.innerHTML = res.html.trim();
        var node = wrap.firstElementChild;
        if (after && after.parentNode === slot) after.after(node);
        else slot.appendChild(node);
        this.initFields(node);
        this.setStatus('');
        node.scrollIntoView({ behavior: 'smooth', block: 'center' });
        this.markDirty();
        this.reposition();
      }).catch(() => this.setStatus('could not add block — connection error'));
    }

    insertBlock(name, after) {
      this.setStatus('adding…');
      fetch('/api/block?name=' + encodeURIComponent(name)).then((r) => r.json()).then((res) => {
        if (!res.html) { this.setStatus(res.error || 'block not found'); return; }
        var wrap = document.createElement('div');
        wrap.innerHTML = res.html.trim();
        var node = wrap.firstElementChild;
        if (after && after.parentNode) after.after(node);
        else this.contentEl.appendChild(node);
        this.initFields(node);
        this.setStatus('');
        node.scrollIntoView({ behavior: 'smooth', block: 'center' });
        this.updateEmptyState();
        this.markDirty();
      }).catch(() => this.setStatus('could not add block — connection error'));
    }

    // "Add after" the selected block: into its enclosing slot when nested,
    // otherwise as a top-level block.
    addAfterActive(anchor) {
      var b = this.activeBlock;
      if (!b) return;
      var slot = b.parentElement && b.parentElement.closest('[data-slot]');
      if (slot) this.openSlotPicker(slot, b);
      else this.openBlockPicker(anchor, b);
    }

    // ---- loop items -------------------------------------------------------
    addItemAfter(item) {
      if (!item) return;
      var loop = item.parentElement;
      var tpl = loop.querySelector(':scope > template[data-loop-item]');
      var node = this.newItem(loop, tpl);
      if (!node) return;
      this.applyItemDefaults(node, loop);   // give the new item sensible default content
      item.after(node);
      this.initFields(node);
      this.selectFirstField(node);          // select it so the author types over the default
      this.markDirty();
    }

    // Fill a fresh item's fields with defaults copied from the first existing
    // item (so the new row matches the list), falling back to a placeholder.
    applyItemDefaults(node, loop) {
      var self = this;
      var sib = loop.querySelector(':scope > .bcms-item');
      qa('[data-type]', node, true).forEach(function (field) {
        var type = field.getAttribute('data-type');
        var name = field.getAttribute('data-field');
        var src = (sib && name) ? sib.querySelector('[data-field="' + name + '"]') : null;
        if (type === 'text') {
          field.textContent = (src && src.textContent.trim()) ? src.textContent : 'New item';
        } else if (type === 'rich') {
          var html = '';
          if (src) {
            var rf = self.richFields.find(function (r) { return r.node === src; });
            html = rf ? rf.editor.getHTML() : src.innerHTML;
          }
          field.innerHTML = (html && html.trim()) ? html : '<p>New item</p>';
        } else if (type === 'link') {
          field.textContent = (src && src.textContent.trim()) ? src.textContent : 'New link';
          field.setAttribute('href', src ? (src.getAttribute('href') || '#') : '#');
        } else if (type === 'image') {
          if (src) {
            field.setAttribute('src', src.getAttribute('src') || '');
            field.setAttribute('alt', src.getAttribute('alt') || '');
          }
        }
      });
    }

    // Focus + select the new item's first editable field so typing replaces it.
    selectFirstField(node) {
      var field = node.querySelector('[data-type="text"], [data-type="rich"]');
      if (field) {
        if (field.getAttribute('data-type') === 'rich') {
          var rf = this.richFields.find(function (r) { return r.node === field; });
          if (rf) { rf.editor.chain().focus().selectAll().run(); return; }
        }
        field.focus();
        try {
          var range = document.createRange(); range.selectNodeContents(field);
          var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        } catch (e) { /* ignore */ }
        return;
      }
      // Link-only item (e.g. a nav list): open its editor with the text selected.
      var link = node.querySelector('[data-type="link"]');
      if (link) link.click();
    }

    newItem(loop, tpl) {
      if (tpl && tpl.content && tpl.content.firstElementChild) {
        return tpl.content.firstElementChild.cloneNode(true);
      }
      var existing = loop.querySelector(':scope > .bcms-item');
      if (!existing) return null;
      var clone = existing.cloneNode(true);
      qa('[data-type="text"], [data-type="rich"]', clone, true).forEach(function (n) {
        n.innerHTML = '';
        n.removeAttribute('contenteditable');
        n.removeAttribute('data-bcms-rid');
        n.__bcms = false;
      });
      qa('[data-type]', clone, true).forEach(function (n) { n.__bcms = false; });
      clone.__bcms = false;
      return clone;
    }

    // ---- node ops ---------------------------------------------------------
    move(node, dir, sel) {
      if (!node) return;
      var sib = dir < 0 ? node.previousElementSibling : node.nextElementSibling;
      while (sib && sel && !sib.matches(sel)) sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;
      if (!sib) return;
      if (dir < 0) node.parentNode.insertBefore(node, sib);
      else node.parentNode.insertBefore(sib, node);
      this.reposition();
      this.markDirty();
    }

    removeNode(node) {
      if (!node) return;
      node.remove();
      this.setActive(null, null);
      this.updateEmptyState();
      this.markDirty();
    }

    uploadFile(file) {
      var fd = new FormData(); fd.append('file', file);
      this.setStatus('uploading…');
      return fetch('/api/upload', { method: 'POST', body: fd }).then((r) => r.json())
        .then((j) => { this.setStatus(j.url ? '' : (j.error || 'upload error')); return j.url; })
        .catch(() => { this.setStatus('upload failed — connection error'); return null; });
    }

    // ---- save -------------------------------------------------------------
    // Current TipTap HTML for a rich field node (falls back to its innerHTML).
    richHtml(node) {
      for (var i = 0; i < this.richFields.length; i++) {
        if (this.richFields[i].node === node) return this.richFields[i].editor.getHTML();
      }
      return node.innerHTML;
    }

    // Serialize a block (or a loop item) into its data bag by reading the field
    // markers the compiler emits. Loops -> arrays of item objects; fields are
    // leaves keyed by data-field. Inverse of the block template — same shape the
    // template reads, so re-rendering reproduces the block.
    // Serialize one block element to {block, data}: its fields/loops/slots plus
    // its @options values. Used at the top level and recursively for slot children.
    serializeBlock(el) {
      var data = this.extractData(el);
      (this.readBlockOptions(el) || []).forEach((opt) => {
        // If an option key collides with an editable field key, keep the edited
        // content rather than overwriting it with the option value (the linter
        // flags such templates; this keeps the user's text either way).
        if (opt && opt.key && !(opt.key in data)) data[opt.key] = this.optionValue(el, opt);
      });
      return { block: el.getAttribute('data-block'), data: data };
    }

    extractData(scope) {
      var self = this;
      var out = {};
      Array.prototype.forEach.call(scope.children, function (child) {
        if (child.tagName.toLowerCase() === 'template') return;   // loop-item skeleton
        if (child.hasAttribute('data-block')) return;             // nested block (handled via its slot)

        if (child.hasAttribute('data-slot')) {
          var kids = [];
          Array.prototype.forEach.call(child.children, function (c) {
            if (c.nodeType === 1 && c.hasAttribute('data-block')) kids.push(self.serializeBlock(c));
          });
          out[child.getAttribute('data-slot')] = kids;
          return;
        }

        if (child.hasAttribute('data-loop')) {
          var items = [];
          Array.prototype.forEach.call(child.children, function (it) {
            if (it.tagName.toLowerCase() === 'template') return;
            if (!it.classList.contains('bcms-item')) return;
            items.push(self.extractData(it));
          });
          out[child.getAttribute('data-loop')] = items;
          return;
        }

        if (child.hasAttribute('data-type')) {
          var type = child.getAttribute('data-type');
          var field = child.getAttribute('data-field');
          if (type === 'text') {
            out[field] = child.textContent;
          } else if (type === 'rich') {
            out[field] = self.richHtml(child);
          } else if (type === 'image') {
            out[field] = child.getAttribute('src') || '';
            var altField = child.getAttribute('data-alt-field');
            if (altField) out[altField] = child.getAttribute('alt') || '';
          } else if (type === 'link') {
            out[field] = child.getAttribute('href') || '';
            var textField = child.getAttribute('data-text-field');
            if (textField) out[textField] = child.textContent;
          }
          return;                                  // fields are leaves
        }

        var inner = self.extractData(child);         // passthrough container
        for (var k in inner) out[k] = inner[k];
      });
      return out;
    }

    serializeBlocks() {
      var self = this, out = [];
      Array.prototype.forEach.call(this.contentEl.children, function (el) {
        if (el.nodeType === 1 && el.hasAttribute('data-block')) out.push(self.serializeBlock(el));
      });
      return out;
    }

    save() {
      if (this._saving) return;                 // ignore double-clicks / rapid re-saves
      this._saving = true;
      if (this.saveBtn) this.saveBtn.disabled = true;
      this.closeFloaters();
      this.hideRichBar();
      this.setStatus('saving…');
      var self = this;
      var doc = {
        layout: this.layout || 'default',
        title: this.title || 'Untitled',
        meta: this.meta || {},
        blocks: this.serializeBlocks()
      };
      // On any failure the edits stay in the DOM and the page stays dirty, so
      // nothing is lost — but a non-technical user won't notice a quiet status
      // change, so hard failures also raise a blocking alert that says the work
      // was NOT saved and is still here.
      fetch('/api/save?slug=' + encodeURIComponent(slug), {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(doc)
      }).then(function (r) {
        if (r.status === 401) {
          self.setStatus('not saved — session expired');
          alert('Your editing session expired, so your changes were NOT saved.\n\nYour edits are still here. Open the site in another browser tab and log in again, then come back to this tab and click Save.');
          return null;                          // handled
        }
        return r.json().catch(function () { return { error: 'unexpected server response (' + r.status + ')' }; });
      }).then(function (j) {
        if (j === null) return;
        if (j && j.ok) { self.markClean(); self.setStatus('saved ✓'); return; }
        var msg = (j && j.error) ? j.error : 'unknown error';
        self.setStatus('not saved — ' + msg);
        alert('Your changes could NOT be saved (' + msg + ').\n\nYour edits are still here — nothing was lost. Try Save again. If it keeps failing, tell your site administrator.');
      }).catch(function () {
        self.setStatus('not saved — connection failed');
        alert('Your changes could NOT be saved — the server could not be reached.\n\nYour edits are still here. Check your connection and click Save again.');
      }).then(function () {                      // always re-enable, success or not
        self._saving = false;
        if (self.saveBtn) self.saveBtn.disabled = false;
      });
    }

    // ---- helpers ----------------------------------------------------------
    floater(cls) { return h('div', { class: 'floater bcms-keep ' + cls }); }
    closeFloaters() { qa('.floater', this.root, false).forEach((f) => { if (f !== this.richBar) f.remove(); }); }
    setStatus(s) { if (this.status) this.status.textContent = s; }
  }

  customElements.define('bcms-editor', BcmsEditor);
  document.body.appendChild(document.createElement('bcms-editor'));

  // ---- module-level DOM helpers ------------------------------------------
  function place(node, rect) {
    var w = node.offsetWidth || 140;
    var hgt = node.offsetHeight || 38;
    var top = rect.top - hgt - 8;
    if (top < BAR_H + 6) top = BAR_H + 6;
    var left = rect.right - w - 12;
    left = Math.max(8, Math.min(left, window.innerWidth - w - 8));
    node.style.top = top + 'px';
    node.style.left = left + 'px';
  }
  function placeBelowRect(node, rect) {
    var w = node.offsetWidth || 220;
    var left = Math.max(8, Math.min(rect.left, window.innerWidth - w - 8));
    var top = Math.min(rect.bottom + 6, window.innerHeight - node.offsetHeight - 8);
    node.style.top = Math.max(BAR_H + 4, top) + 'px';
    node.style.left = left + 'px';
  }
  function anchorRect(anchor) { return anchor.getBoundingClientRect(); }

  function h(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (kids != null) {
      if (typeof kids === 'string') n.textContent = kids;
      else (Array.isArray(kids) ? kids : [kids]).forEach(function (c) {
        n.appendChild(typeof c === 'string' ? t(c) : c);
      });
    }
    return n;
  }
  function t(s) { return document.createTextNode(s); }
  function btn(label, fn, cls) {
    var b = h('button', cls ? { class: cls } : null, label);
    if (fn) b.addEventListener('click', function (e) { e.stopPropagation(); fn(); });
    return b;
  }
  function input(placeholder, value) {
    var i = document.createElement('input');
    i.type = 'text'; i.placeholder = placeholder; i.value = value || '';
    return i;
  }
  function qa(sel, root, includeSelf) {
    var list = Array.prototype.slice.call(root.querySelectorAll(sel));
    if (includeSelf && root.nodeType === 1 && root.matches && root.matches(sel)) list.unshift(root);
    return list;
  }
})();
