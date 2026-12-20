/* Embroidery Visual Menu Builder Modal
   Exposes window.EmbroideryMenuBuilder. Supports Link, Dropdown, Flyout (3-level),
   Half Mega, Mega Menu, Columns, Slide-Left/Right, Accordion & Fullscreen Overlay. */
(function (root) {
  'use strict';

  function clone(v) {
    return JSON.parse(JSON.stringify(v));
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function ensureItemDefaultsForType(item, type) {
    item.menu_type = type;
    if ((type === 'dropdown' || type === 'flyout') && !Array.isArray(item.children)) {
      item.children = [
        { label: 'Submenu Item 1', url: '#', icon: 'fa fa-angle-right', description: 'Short subtitle' },
        { label: 'Submenu Item 2', url: '#', icon: 'fa fa-angle-right', description: 'Short subtitle' }
      ];
    }
    if ((type === 'mega' || type === 'half_mega' || type === 'columns') && !Array.isArray(item.columns)) {
      item.columns = [
        {
          title: 'Category One',
          links: [
            { label: 'Overview', url: '#', icon: 'fa fa-compass', description: 'Explore features' },
            { label: 'Highlights', url: '#', icon: 'fa fa-star', description: 'Key capabilities' }
          ]
        },
        {
          title: 'Category Two',
          links: [
            { label: 'Documentation', url: '#', icon: 'fa fa-book', description: 'Guides & specs' },
            { label: 'Support', url: '#', icon: 'fa fa-life-ring', description: 'Get help fast' }
          ]
        }
      ];
    }
    if ((type === 'mega' || type === 'half_mega') && !item.featured) {
      item.featured = {
        enabled: true,
        title: 'Featured Spotlight',
        description: 'Add a visual highlight card beside your menu links.',
        image_url: '/assets/images/ms-product-studio.jpg',
        cta_text: 'Learn More',
        cta_url: '#'
      };
    }
  }

  function open(options = {}) {
    const sc = root.EmbroiderySiteChrome;
    if (!sc) return;

    document.getElementById('emb-mb-backdrop')?.remove();

    const pages = Array.isArray(options.pages) ? options.pages : [];
    const onPickIcon = typeof options.onPickIcon === 'function' ? options.onPickIcon : null;
    const onPickMedia = typeof options.onPickMedia === 'function' ? options.onPickMedia : null;
    const onApply = typeof options.onApply === 'function' ? options.onApply : null;

    const draft = sc.normalizeHeader(clone(options.header || sc.DEFAULT_HEADER));
    if (!Array.isArray(draft.menu_items)) draft.menu_items = [];
    if (!draft.menu_settings) draft.menu_settings = { ...sc.DEFAULT_MENU_SETTINGS };

    const ui = {
      tab: 'structure', // structure | responsive | presets
      selectedIdx: draft.menu_items.length ? 0 : -1,
      previewWidth: 1120,
      previewOpenMenu: true,
      previewMobileOpen: false,
      showPreview: true
    };

    const backdrop = document.createElement('div');
    backdrop.id = 'emb-mb-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    backdrop.setAttribute('aria-label', 'Menu Builder');

    backdrop.innerHTML = `
      <div id="emb-mb-modal">
        <div class="emb-mb-header">
          <div class="emb-mb-title">
            <i class="fa fa-bars" aria-hidden="true"></i>
            <span>Menu Builder</span>
          </div>
          <div class="emb-mb-tabs">
            <button type="button" class="emb-mb-tab active" data-mb-tab="structure">Menu Structure</button>
            <button type="button" class="emb-mb-tab" data-mb-tab="responsive">Responsive &amp; Motion</button>
            <button type="button" class="emb-mb-tab" data-mb-tab="presets">Presets</button>
          </div>
          <button type="button" class="emb-mb-close" data-mb-close aria-label="Close"><i class="fa fa-times"></i></button>
        </div>

        <div class="emb-mb-preview-bar">
          <div class="emb-mb-preview-controls">
            <span>Preview width:</span>
            <input type="range" class="emb-mb-width-slider" id="mb-width-slider" min="360" max="1220" step="10" value="${ui.previewWidth}" />
            <span id="mb-width-label" style="font-variant-numeric:tabular-nums;min-width:44px;">${ui.previewWidth}px</span>
            <span id="mb-bp-label" style="opacity:0.7;">Desktop</span>
          </div>
          <div class="emb-mb-preview-controls">
            <button type="button" class="emb-mb-dev-btn active" data-mb-width="1120"><i class="fa fa-desktop"></i> Desktop</button>
            <button type="button" class="emb-mb-dev-btn" data-mb-width="768"><i class="fa fa-tablet"></i> Tablet</button>
            <button type="button" class="emb-mb-dev-btn" data-mb-width="390"><i class="fa fa-mobile"></i> Mobile</button>
            <button type="button" class="emb-mb-dev-btn active" id="mb-toggle-open" title="Toggle Active Menu Panel"><i class="fa fa-eye"></i> Open Menu</button>
            <button type="button" class="emb-mb-dev-btn" id="mb-toggle-stage" title="Hide/Show Live Preview"><i class="fa fa-chevron-up"></i></button>
          </div>
        </div>

        <div class="emb-mb-stage-wrap" id="mb-stage-wrap">
          <div class="emb-sh-preview-stage" id="mb-stage" style="width:${ui.previewWidth}px;"></div>
        </div>

        <div class="emb-mb-body" id="mb-body"></div>

        <div class="emb-mb-footer">
          <span style="font-size:11px;color:#6d7882;">Drag the preview width slider to test smooth layout transitions across breakpoints.</span>
          <div style="display:flex;gap:8px;">
            <button type="button" class="emb-mb-btn" data-mb-close>Cancel</button>
            <button type="button" class="emb-mb-btn success" id="mb-apply"><i class="fa fa-check"></i> Apply &amp; Save Header</button>
          </div>
        </div>
      </div>
    `;

    document.body.appendChild(backdrop);

    const $ = (id) => backdrop.querySelector(`#${id}`);

    function close() {
      document.removeEventListener('keydown', onEsc);
      backdrop.remove();
    }

    function onEsc(e) {
      if (e.key === 'Escape' && !document.getElementById('emb-icon-modal-backdrop') && !document.getElementById('emb-media-backdrop')) {
        close();
      }
    }
    document.addEventListener('keydown', onEsc);

    backdrop.querySelectorAll('[data-mb-close]').forEach(btn => btn.addEventListener('click', close));
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) close();
    });

    function computePreviewBpLabel(w) {
      const bp = Number(draft.menu_settings?.breakpoint) || 960;
      if (w <= 600) return 'Mobile';
      if (w < bp) return 'Compact (Overlay)';
      return 'Desktop';
    }

    function renderPreview() {
      const stage = $('mb-stage');
      const wrap = $('mb-stage-wrap');
      if (!stage || !wrap) return;
      wrap.classList.toggle('is-collapsed', !ui.showPreview);
      if (!ui.showPreview) return;

      const bp = Number(draft.menu_settings?.breakpoint) || 960;
      const isCompact = ui.previewWidth < bp || draft.menu_settings?.desktop_fullscreen_toggle;
      const showOverlay = ui.previewOpenMenu && isCompact;

      stage.style.width = `${ui.previewWidth}px`;
      stage.classList.toggle('is-overlay-open', showOverlay);

      const headerHtml = sc.renderHeader(draft, {
        openIndex: ui.previewOpenMenu && !isCompact ? ui.selectedIdx : -1,
        mobileOpen: showOverlay
      });

      stage.innerHTML = `${headerHtml}<div class="emb-mb-stage-placeholder"><span>Page canvas below header</span><span>${draft.menu_settings.mobile_mode} · ${draft.menu_settings.panel_animation}</span></div>`;
      sc.initAll(stage, stage);

      const labelEl = $('mb-width-label');
      const bpEl = $('mb-bp-label');
      if (labelEl) labelEl.textContent = `${ui.previewWidth}px`;
      if (bpEl) bpEl.textContent = computePreviewBpLabel(ui.previewWidth);
      const toggleBtn = $('mb-toggle-open');
      if (toggleBtn) toggleBtn.classList.toggle('active', ui.previewOpenMenu);
      backdrop.querySelectorAll('[data-mb-width]').forEach(btn => {
        btn.classList.toggle('active', Math.abs(Number(btn.dataset.mbWidth) - ui.previewWidth) < 20);
      });
    }

    function pageOptionsHtml() {
      return `<option value="">Link to page...</option>` +
        pages.map(pg => `<option value="/preview/${esc(pg.id)}">${esc(pg.title)}</option>`).join('');
    }

    function renderBody() {
      const body = $('mb-body');
      if (!body) return;
      backdrop.querySelectorAll('[data-mb-tab]').forEach(t => {
        t.classList.toggle('active', t.dataset.mbTab === ui.tab);
      });

      if (ui.tab === 'responsive') {
        renderResponsiveTab(body);
      } else if (ui.tab === 'presets') {
        renderPresetsTab(body);
      } else {
        renderStructureTab(body);
      }
      renderPreview();
    }

    function renderStructureTab(body) {
      const items = draft.menu_items;
      if (ui.selectedIdx >= items.length) ui.selectedIdx = items.length - 1;
      const sel = ui.selectedIdx >= 0 ? items[ui.selectedIdx] : null;
      const typeLabelMap = Object.fromEntries(sc.MENU_TYPES.map(t => [t.id, t.label]));

      const listHtml = items.map((it, idx) => {
        const t = it.menu_type || 'link';
        const subCount = (t === 'mega' || t === 'half_mega' || t === 'columns')
          ? `${(it.columns || []).length} col`
          : (Array.isArray(it.children) && it.children.length ? `${it.children.length} sub` : '');
        return `<div class="emb-mb-item-row ${idx === ui.selectedIdx ? 'active' : ''}" data-mb-sel="${idx}">
          <div class="emb-mb-item-meta">
            <div class="emb-mb-item-name">${it.icon ? `<i class="${esc(it.icon)}" style="color:#B7084E;margin-right:5px;"></i>` : ''}${esc(it.label || 'Untitled')}</div>
            <div class="emb-mb-item-sub">${esc(typeLabelMap[t] || t)}${subCount ? ` · ${subCount}` : ''}${it.highlight ? ` · ${esc(it.highlight)}` : ''}</div>
          </div>
          <div class="emb-mb-mini-actions">
            <button type="button" class="emb-mb-icon-btn" data-mb-move="${idx}:-1" title="Move Up" ${idx === 0 ? 'disabled style="opacity:0.3;"' : ''}><i class="fa fa-angle-up"></i></button>
            <button type="button" class="emb-mb-icon-btn" data-mb-move="${idx}:1" title="Move Down" ${idx === items.length - 1 ? 'disabled style="opacity:0.3;"' : ''}><i class="fa fa-angle-down"></i></button>
            <button type="button" class="emb-mb-icon-btn" data-mb-dup="${idx}" title="Duplicate"><i class="fa fa-clone"></i></button>
            <button type="button" class="emb-mb-icon-btn" data-mb-del="${idx}" title="Delete"><i class="fa fa-trash"></i></button>
          </div>
        </div>`;
      }).join('');

      body.innerHTML = `<div class="emb-mb-structure">
        <div class="emb-mb-sidebar">
          <div class="emb-mb-side-head">
            <span>Menu Items (${items.length})</span>
            <button type="button" class="emb-mb-btn primary sm" id="mb-add-item"><i class="fa fa-plus"></i> Add</button>
          </div>
          <div class="emb-mb-item-list">${listHtml || '<div style="padding:18px;text-align:center;color:#818a91;font-size:12px;">No menu items yet.</div>'}</div>
        </div>
        <div class="emb-mb-inspector" id="mb-inspector">${sel ? renderItemInspectorHtml(sel) : '<div style="padding:36px;text-align:center;color:#818a91;font-size:13px;">Select or add a menu item to configure its style.</div>'}</div>
      </div>`;

      $('mb-add-item')?.addEventListener('click', () => {
        draft.menu_items.push({ label: 'New Menu Item', url: '#', menu_type: 'link' });
        ui.selectedIdx = draft.menu_items.length - 1;
        renderBody();
      });

      body.querySelectorAll('[data-mb-sel]').forEach(row => {
        row.addEventListener('click', () => {
          ui.selectedIdx = Number(row.dataset.mbSel);
          renderBody();
        });
      });

      body.querySelectorAll('[data-mb-move]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const [idx, delta] = btn.dataset.mbMove.split(':').map(Number);
          const next = idx + delta;
          if (next < 0 || next >= draft.menu_items.length) return;
          const [moved] = draft.menu_items.splice(idx, 1);
          draft.menu_items.splice(next, 0, moved);
          ui.selectedIdx = next;
          renderBody();
        });
      });

      body.querySelectorAll('[data-mb-dup]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const idx = Number(btn.dataset.mbDup);
          const copy = clone(draft.menu_items[idx]);
          copy.label = `${copy.label} (Copy)`;
          draft.menu_items.splice(idx + 1, 0, copy);
          ui.selectedIdx = idx + 1;
          renderBody();
        });
      });

      body.querySelectorAll('[data-mb-del]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const idx = Number(btn.dataset.mbDel);
          draft.menu_items.splice(idx, 1);
          ui.selectedIdx = Math.min(ui.selectedIdx, draft.menu_items.length - 1);
          renderBody();
        });
      });

      if (sel) bindItemInspector(body, sel);
    }

    function renderItemInspectorHtml(it) {
      const type = it.menu_type || 'link';
      let extraHtml = '';

      if (type === 'dropdown' || type === 'flyout') {
        const kids = Array.isArray(it.children) ? it.children : [];
        const isFlyout = type === 'flyout';
        extraHtml = `<div class="emb-mb-section">
          <div class="emb-mb-sec-title">
            <span>${isFlyout ? 'Flyout Items (supports nested sub-levels)' : 'Dropdown Items'} (${kids.length})</span>
            <button type="button" class="emb-mb-btn primary sm" id="mb-add-child"><i class="fa fa-plus"></i> Add Sub-item</button>
          </div>
          ${kids.map((ch, ci) => {
            const gKids = Array.isArray(ch.children) ? ch.children : [];
            return `<div class="emb-mb-node-box">
              <div class="emb-mb-grid-3" style="align-items:end;">
                <label class="emb-mb-field">Label<input type="text" class="emb-mb-input" data-ch-label="${ci}" value="${esc(ch.label || '')}" /></label>
                <label class="emb-mb-field">URL<input type="text" class="emb-mb-input" data-ch-url="${ci}" value="${esc(ch.url || '#')}" /></label>
                <div class="emb-mb-inline">
                  <button type="button" class="emb-mb-btn sm" data-ch-icon="${ci}" title="Pick Icon"><i class="${esc(ch.icon || 'fa fa-star-o')}"></i> Icon</button>
                  ${isFlyout ? `<button type="button" class="emb-mb-btn sm" data-ch-add-gc="${ci}" title="Add Nested Flyout Level">+ Level 3</button>` : ''}
                  <button type="button" class="emb-mb-icon-btn" data-ch-del="${ci}" title="Remove"><i class="fa fa-trash"></i></button>
                </div>
              </div>
              <div class="emb-mb-grid-2" style="margin-top:6px;">
                <label class="emb-mb-field">Description<input type="text" class="emb-mb-input" data-ch-desc="${ci}" value="${esc(ch.description || '')}" placeholder="Optional short description" /></label>
                <label class="emb-mb-field">Quick Page<select class="emb-mb-select" data-ch-page="${ci}">${pageOptionsHtml()}</select></label>
              </div>
              ${isFlyout && gKids.length ? `<div class="emb-mb-nested-list">
                ${gKids.map((g, gi) => `<div class="emb-mb-inline">
                  <input type="text" class="emb-mb-input" data-gc-label="${ci}:${gi}" value="${esc(g.label || '')}" placeholder="Level 3 label" />
                  <input type="text" class="emb-mb-input" data-gc-url="${ci}:${gi}" value="${esc(g.url || '#')}" placeholder="URL" />
                  <button type="button" class="emb-mb-icon-btn" data-gc-del="${ci}:${gi}" title="Remove"><i class="fa fa-times"></i></button>
                </div>`).join('')}
              </div>` : ''}
            </div>`;
          }).join('') || '<div style="font-size:12px;color:#818a91;">No sub-items yet. Click Add Sub-item.</div>'}
        </div>`;
      } else if (type === 'mega' || type === 'half_mega' || type === 'columns') {
        const cols = Array.isArray(it.columns) ? it.columns : [];
        const maxCols = type === 'half_mega' ? 2 : 4;
        extraHtml = `<div class="emb-mb-section">
          <div class="emb-mb-sec-title">
            <span>Menu Columns (${cols.length}/${maxCols})</span>
            ${cols.length < maxCols ? `<button type="button" class="emb-mb-btn primary sm" id="mb-add-col"><i class="fa fa-plus"></i> Add Column</button>` : ''}
          </div>
          <div class="emb-mb-cols-grid">
            ${cols.map((col, ci) => `<div class="emb-mb-col-card">
              <div class="emb-mb-inline">
                <input type="text" class="emb-mb-input" data-col-title="${ci}" value="${esc(col.title || '')}" placeholder="Column Heading" style="font-weight:700;" />
                <button type="button" class="emb-mb-icon-btn" data-col-del="${ci}" title="Remove Column"><i class="fa fa-trash"></i></button>
              </div>
              ${(Array.isArray(col.links) ? col.links : []).map((l, li) => `<div class="emb-mb-col-link">
                <div class="emb-mb-inline">
                  <input type="text" class="emb-mb-input" data-cl-label="${ci}:${li}" value="${esc(l.label || '')}" placeholder="Link label" />
                  <button type="button" class="emb-mb-btn sm" data-cl-icon="${ci}:${li}" title="Icon"><i class="${esc(l.icon || 'fa fa-circle-o')}"></i></button>
                  <button type="button" class="emb-mb-icon-btn" data-cl-del="${ci}:${li}" title="Delete"><i class="fa fa-times"></i></button>
                </div>
                <div class="emb-mb-grid-2">
                  <input type="text" class="emb-mb-input" data-cl-url="${ci}:${li}" value="${esc(l.url || '#')}" placeholder="URL" />
                  <input type="text" class="emb-mb-input" data-cl-desc="${ci}:${li}" value="${esc(l.description || '')}" placeholder="Subtitle" />
                </div>
              </div>`).join('')}
              <button type="button" class="emb-mb-btn sm" data-cl-add="${ci}" style="justify-content:center;"><i class="fa fa-plus"></i> Add Link</button>
            </div>`).join('')}
          </div>
        </div>`;

        if (type === 'mega' || type === 'half_mega') {
          const f = it.featured || (it.featured = { enabled: false, title: '', description: '', image_url: '', cta_text: '', cta_url: '#' });
          extraHtml += `<div class="emb-mb-section">
            <div class="emb-mb-sec-title">
              <span>Featured Spotlight Card</span>
              <label style="display:flex;align-items:center;gap:6px;font-weight:500;cursor:pointer;">
                <input type="checkbox" id="mb-feat-en" ${f.enabled ? 'checked' : ''} style="accent-color:#B7084E;" /> Show Card
              </label>
            </div>
            <div class="emb-mb-grid-2">
              <label class="emb-mb-field">Card Title<input type="text" class="emb-mb-input" id="mb-feat-title" value="${esc(f.title || '')}" /></label>
              <label class="emb-mb-field">Image URL
                <div class="emb-mb-inline">
                  <input type="text" class="emb-mb-input" id="mb-feat-img" value="${esc(f.image_url || '')}" placeholder="/assets/images/ms-product-studio.jpg" />
                  <button type="button" class="emb-mb-btn sm" id="mb-feat-media"><i class="fa fa-picture-o"></i> Media</button>
                </div>
              </label>
              <label class="emb-mb-field" style="grid-column:1/-1;">Description<input type="text" class="emb-mb-input" id="mb-feat-desc" value="${esc(f.description || '')}" /></label>
              <label class="emb-mb-field">CTA Label<input type="text" class="emb-mb-input" id="mb-feat-cta" value="${esc(f.cta_text || '')}" /></label>
              <label class="emb-mb-field">CTA Link<input type="text" class="emb-mb-input" id="mb-feat-url" value="${esc(f.cta_url || '#')}" /></label>
            </div>
          </div>`;
        }
      }

      return `
        <div class="emb-mb-section">
          <div class="emb-mb-sec-title"><span>General Settings</span></div>
          <div class="emb-mb-grid-3">
            <label class="emb-mb-field">Label<input type="text" class="emb-mb-input" id="mb-it-label" value="${esc(it.label || '')}" /></label>
            <label class="emb-mb-field">URL<input type="text" class="emb-mb-input" id="mb-it-url" value="${esc(it.url || '#')}" /></label>
            <label class="emb-mb-field">Link to Page<select class="emb-mb-select" id="mb-it-page">${pageOptionsHtml()}</select></label>
            <label class="emb-mb-field">Icon
              <div class="emb-mb-inline">
                <input type="text" class="emb-mb-input" id="mb-it-icon" value="${esc(it.icon || '')}" placeholder="Optional" />
                <button type="button" class="emb-mb-btn sm" id="mb-it-icon-pick"><i class="fa fa-smile-o"></i></button>
              </div>
            </label>
            <label class="emb-mb-field">Highlight Label
              <select class="emb-mb-select" id="mb-it-hl">
                <option value="" ${!it.highlight ? 'selected' : ''}>None</option>
                <option value="New" ${it.highlight === 'New' ? 'selected' : ''}>New</option>
                <option value="Hot" ${it.highlight === 'Hot' ? 'selected' : ''}>Hot</option>
                <option value="Pro" ${it.highlight === 'Pro' ? 'selected' : ''}>Pro</option>
              </select>
            </label>
          </div>
        </div>
        <div class="emb-mb-section">
          <div class="emb-mb-sec-title"><span>Menu Type</span></div>
          <div class="emb-mb-type-grid">
            ${sc.MENU_TYPES.map(mt => `<button type="button" class="emb-mb-type-card ${type === mt.id ? 'active' : ''}" data-mb-type="${mt.id}">
              <i class="${mt.icon}" aria-hidden="true"></i>
              <strong>${esc(mt.label)}</strong>
              <span>${esc(mt.desc)}</span>
            </button>`).join('')}
          </div>
        </div>
        ${extraHtml}
      `;
    }

    function bindItemInspector(body, it) {
      $('mb-it-label')?.addEventListener('input', (e) => { it.label = e.target.value; renderPreview(); });
      $('mb-it-url')?.addEventListener('input', (e) => { it.url = e.target.value; renderPreview(); });
      $('mb-it-icon')?.addEventListener('input', (e) => { it.icon = e.target.value; renderPreview(); });
      $('mb-it-hl')?.addEventListener('change', (e) => { it.highlight = e.target.value; renderBody(); });
      $('mb-it-page')?.addEventListener('change', (e) => {
        if (!e.target.value) return;
        it.url = e.target.value;
        if (!it.label || it.label === 'New Menu Item') it.label = e.target.options[e.target.selectedIndex].textContent;
        renderBody();
      });
      $('mb-it-icon-pick')?.addEventListener('click', () => {
        if (!onPickIcon) return;
        onPickIcon({
          value: it.icon || '',
          title: 'Menu Item Icon',
          onSelect: (cls) => { it.icon = cls; renderBody(); }
        });
      });

      body.querySelectorAll('[data-mb-type]').forEach(btn => {
        btn.addEventListener('click', () => {
          ensureItemDefaultsForType(it, btn.dataset.mbType);
          ui.previewOpenMenu = true;
          renderBody();
        });
      });

      // Dropdown & Flyout bindings
      $('mb-add-child')?.addEventListener('click', () => {
        if (!Array.isArray(it.children)) it.children = [];
        it.children.push({ label: 'Submenu Item', url: '#', icon: 'fa fa-angle-right', description: '' });
        renderBody();
      });
      body.querySelectorAll('[data-ch-label]').forEach(el => {
        const ci = Number(el.dataset.chLabel);
        el.addEventListener('input', () => { it.children[ci].label = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-ch-url]').forEach(el => {
        const ci = Number(el.dataset.chUrl);
        el.addEventListener('input', () => { it.children[ci].url = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-ch-desc]').forEach(el => {
        const ci = Number(el.dataset.chDesc);
        el.addEventListener('input', () => { it.children[ci].description = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-ch-page]').forEach(el => {
        const ci = Number(el.dataset.chPage);
        el.addEventListener('change', () => {
          if (!el.value) return;
          it.children[ci].url = el.value;
          it.children[ci].label = el.options[el.selectedIndex].textContent;
          renderBody();
        });
      });
      body.querySelectorAll('[data-ch-icon]').forEach(el => {
        const ci = Number(el.dataset.chIcon);
        el.addEventListener('click', () => {
          if (!onPickIcon) return;
          onPickIcon({
            value: it.children[ci].icon || '',
            title: 'Submenu Icon',
            onSelect: (cls) => { it.children[ci].icon = cls; renderBody(); }
          });
        });
      });
      body.querySelectorAll('[data-ch-add-gc]').forEach(el => {
        const ci = Number(el.dataset.chAddGc);
        el.addEventListener('click', () => {
          if (!Array.isArray(it.children[ci].children)) it.children[ci].children = [];
          it.children[ci].children.push({ label: 'Flyout Link', url: '#' });
          renderBody();
        });
      });
      body.querySelectorAll('[data-ch-del]').forEach(el => {
        const ci = Number(el.dataset.chDel);
        el.addEventListener('click', () => { it.children.splice(ci, 1); renderBody(); });
      });
      body.querySelectorAll('[data-gc-label]').forEach(el => {
        const [ci, gi] = el.dataset.gcLabel.split(':').map(Number);
        el.addEventListener('input', () => { it.children[ci].children[gi].label = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-gc-url]').forEach(el => {
        const [ci, gi] = el.dataset.gcUrl.split(':').map(Number);
        el.addEventListener('input', () => { it.children[ci].children[gi].url = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-gc-del]').forEach(el => {
        const [ci, gi] = el.dataset.gcDel.split(':').map(Number);
        el.addEventListener('click', () => { it.children[ci].children.splice(gi, 1); renderBody(); });
      });

      // Mega / Half-Mega / Columns bindings
      $('mb-add-col')?.addEventListener('click', () => {
        if (!Array.isArray(it.columns)) it.columns = [];
        it.columns.push({ title: `Column ${it.columns.length + 1}`, links: [{ label: 'New Link', url: '#', description: '' }] });
        renderBody();
      });
      body.querySelectorAll('[data-col-title]').forEach(el => {
        const ci = Number(el.dataset.colTitle);
        el.addEventListener('input', () => { it.columns[ci].title = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-col-del]').forEach(el => {
        const ci = Number(el.dataset.colDel);
        el.addEventListener('click', () => { it.columns.splice(ci, 1); renderBody(); });
      });
      body.querySelectorAll('[data-cl-add]').forEach(el => {
        const ci = Number(el.dataset.clAdd);
        el.addEventListener('click', () => {
          if (!Array.isArray(it.columns[ci].links)) it.columns[ci].links = [];
          it.columns[ci].links.push({ label: 'New Link', url: '#', description: '' });
          renderBody();
        });
      });
      body.querySelectorAll('[data-cl-label]').forEach(el => {
        const [ci, li] = el.dataset.clLabel.split(':').map(Number);
        el.addEventListener('input', () => { it.columns[ci].links[li].label = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-cl-url]').forEach(el => {
        const [ci, li] = el.dataset.clUrl.split(':').map(Number);
        el.addEventListener('input', () => { it.columns[ci].links[li].url = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-cl-desc]').forEach(el => {
        const [ci, li] = el.dataset.clDesc.split(':').map(Number);
        el.addEventListener('input', () => { it.columns[ci].links[li].description = el.value; renderPreview(); });
      });
      body.querySelectorAll('[data-cl-icon]').forEach(el => {
        const [ci, li] = el.dataset.clIcon.split(':').map(Number);
        el.addEventListener('click', () => {
          if (!onPickIcon) return;
          onPickIcon({
            value: it.columns[ci].links[li].icon || '',
            title: 'Column Link Icon',
            onSelect: (cls) => { it.columns[ci].links[li].icon = cls; renderBody(); }
          });
        });
      });
      body.querySelectorAll('[data-cl-del]').forEach(el => {
        const [ci, li] = el.dataset.clDel.split(':').map(Number);
        el.addEventListener('click', () => { it.columns[ci].links.splice(li, 1); renderBody(); });
      });

      // Featured Spotlight card
      $('mb-feat-en')?.addEventListener('change', (e) => { it.featured.enabled = e.target.checked; renderPreview(); });
      $('mb-feat-title')?.addEventListener('input', (e) => { it.featured.title = e.target.value; renderPreview(); });
      $('mb-feat-img')?.addEventListener('input', (e) => { it.featured.image_url = e.target.value; renderPreview(); });
      $('mb-feat-desc')?.addEventListener('input', (e) => { it.featured.description = e.target.value; renderPreview(); });
      $('mb-feat-cta')?.addEventListener('input', (e) => { it.featured.cta_text = e.target.value; renderPreview(); });
      $('mb-feat-url')?.addEventListener('input', (e) => { it.featured.cta_url = e.target.value; renderPreview(); });
      $('mb-feat-media')?.addEventListener('click', () => {
        if (!onPickMedia) return;
        onPickMedia({
          value: it.featured.image_url || '',
          title: 'Featured Menu Image',
          onSelect: (media) => { it.featured.image_url = media.url; renderBody(); }
        });
      });
    }

    function renderResponsiveTab(body) {
      const ms = draft.menu_settings;
      body.innerHTML = `<div class="emb-mb-scroll-pane">
        <div class="emb-mb-section">
          <div class="emb-mb-sec-title"><span>Responsive Layout &amp; Breakpoint</span></div>
          <div class="emb-mb-grid-3">
            <label class="emb-mb-field">Mobile / Overlay Style
              <select class="emb-mb-select" id="mb-ms-mobile">
                ${sc.MOBILE_MODES.map(m => `<option value="${m.id}" ${ms.mobile_mode === m.id ? 'selected' : ''}>${esc(m.label)} — ${esc(m.desc)}</option>`).join('')}
              </select>
            </label>
            <label class="emb-mb-field">Collapse Breakpoint
              <select class="emb-mb-select" id="mb-ms-bp">
                ${[[768, '768px (Mobile)'], [900, '900px (Compact Tablet)'], [960, '960px (Default)'], [1024, '1024px (Tablet Landscape)'], [1200, '1200px (Small Desktop)'], [9999, 'Always Compact / Fullscreen']].map(([v, lbl]) => `<option value="${v}" ${Number(ms.breakpoint) === v ? 'selected' : ''}>${lbl}</option>`).join('')}
              </select>
            </label>
            <label class="emb-mb-field">Desktop Alignment
              <select class="emb-mb-select" id="mb-ms-align">
                <option value="left" ${ms.menu_align === 'left' ? 'selected' : ''}>Left</option>
                <option value="center" ${ms.menu_align === 'center' ? 'selected' : ''}>Center</option>
                <option value="right" ${ms.menu_align === 'right' ? 'selected' : ''}>Right</option>
              </select>
            </label>
          </div>
          <div class="emb-mb-grid-2" style="margin-top:10px;">
            <label class="emb-mb-toggle"><span>Always show fullscreen / menu toggle on desktop</span><input type="checkbox" id="mb-ms-desk-ov" ${ms.desktop_fullscreen_toggle ? 'checked' : ''} /></label>
            <label class="emb-mb-toggle"><span>Animated underline on hover</span><input type="checkbox" id="mb-ms-underline" ${ms.hover_underline !== false ? 'checked' : ''} /></label>
          </div>
        </div>

        <div class="emb-mb-section">
          <div class="emb-mb-sec-title"><span>Motion &amp; Interaction</span></div>
          <div class="emb-mb-grid-3">
            <label class="emb-mb-field">Panel Entrance Animation
              <select class="emb-mb-select" id="mb-ms-anim">
                ${sc.PANEL_ANIMATIONS.map(a => `<option value="${a.id}" ${ms.panel_animation === a.id ? 'selected' : ''}>${esc(a.label)}</option>`).join('')}
              </select>
            </label>
            <label class="emb-mb-field">Desktop Open Trigger
              <select class="emb-mb-select" id="mb-ms-trigger">
                <option value="hover" ${ms.trigger_mode !== 'click' ? 'selected' : ''}>Hover (with grace delay)</option>
                <option value="click" ${ms.trigger_mode === 'click' ? 'selected' : ''}>Click to toggle</option>
              </select>
            </label>
            <label class="emb-mb-field">Panel Corner Radius (<span id="mb-ms-rad-val">${ms.panel_radius}px</span>)
              <input type="range" id="mb-ms-rad" min="0" max="18" value="${ms.panel_radius}" style="accent-color:#B7084E;" />
            </label>
            <label class="emb-mb-field">Item Spacing (<span id="mb-ms-gap-val">${ms.gap}px</span>)
              <input type="range" id="mb-ms-gap" min="10" max="48" value="${ms.gap}" style="accent-color:#B7084E;" />
            </label>
            <label class="emb-mb-field">Font Size (<span id="mb-ms-fs-val">${ms.font_size}px</span>)
              <input type="range" id="mb-ms-fs" min="12" max="18" value="${ms.font_size}" style="accent-color:#B7084E;" />
            </label>
          </div>
        </div>

        <div class="emb-mb-section">
          <div class="emb-mb-sec-title"><span>Dropdown &amp; Mega Panel Colors</span></div>
          <div class="emb-mb-grid-3">
            <label class="emb-mb-field">Panel Background
              <div class="emb-mb-color-row"><input type="color" id="mb-ms-pbg" value="${esc(ms.panel_bg || '#ffffff')}" /><span style="font-weight:400;">${esc(ms.panel_bg)}</span></div>
            </label>
            <label class="emb-mb-field">Panel Text
              <div class="emb-mb-color-row"><input type="color" id="mb-ms-ptxt" value="${esc(ms.panel_text || '#2d343a')}" /><span style="font-weight:400;">${esc(ms.panel_text)}</span></div>
            </label>
            <label class="emb-mb-field">Panel Border
              <div class="emb-mb-color-row"><input type="color" id="mb-ms-pbrd" value="${esc(ms.panel_border || '#e6e9ec')}" /><span style="font-weight:400;">${esc(ms.panel_border)}</span></div>
            </label>
          </div>
        </div>
      </div>`;

      $('mb-ms-mobile')?.addEventListener('change', (e) => { ms.mobile_mode = e.target.value; renderPreview(); });
      $('mb-ms-bp')?.addEventListener('change', (e) => { ms.breakpoint = Number(e.target.value); renderPreview(); });
      $('mb-ms-align')?.addEventListener('change', (e) => { ms.menu_align = e.target.value; renderPreview(); });
      $('mb-ms-desk-ov')?.addEventListener('change', (e) => { ms.desktop_fullscreen_toggle = e.target.checked; renderPreview(); });
      $('mb-ms-underline')?.addEventListener('change', (e) => { ms.hover_underline = e.target.checked; renderPreview(); });
      $('mb-ms-anim')?.addEventListener('change', (e) => { ms.panel_animation = e.target.value; renderPreview(); });
      $('mb-ms-trigger')?.addEventListener('change', (e) => { ms.trigger_mode = e.target.value; renderPreview(); });
      $('mb-ms-rad')?.addEventListener('input', (e) => {
        ms.panel_radius = Number(e.target.value);
        $('mb-ms-rad-val').textContent = `${ms.panel_radius}px`;
        renderPreview();
      });
      $('mb-ms-gap')?.addEventListener('input', (e) => {
        ms.gap = Number(e.target.value);
        $('mb-ms-gap-val').textContent = `${ms.gap}px`;
        renderPreview();
      });
      $('mb-ms-fs')?.addEventListener('input', (e) => {
        ms.font_size = Number(e.target.value);
        $('mb-ms-fs-val').textContent = `${ms.font_size}px`;
        renderPreview();
      });
      $('mb-ms-pbg')?.addEventListener('input', (e) => { ms.panel_bg = e.target.value; renderPreview(); });
      $('mb-ms-ptxt')?.addEventListener('input', (e) => { ms.panel_text = e.target.value; renderPreview(); });
      $('mb-ms-pbrd')?.addEventListener('input', (e) => { ms.panel_border = e.target.value; renderPreview(); });
    }

    function renderPresetsTab(body) {
      body.innerHTML = `<div class="emb-mb-scroll-pane">
        <div class="emb-mb-preset-grid">
          ${sc.MENU_PRESETS.map(p => `<div class="emb-mb-preset-card">
            <h4>${esc(p.name)}</h4>
            <p>${esc(p.desc)}</p>
            <div style="font-size:11px;color:#818a91;">${p.menu_items.length} items · ${esc(p.menu_settings.mobile_mode)} · ${esc(p.menu_settings.panel_animation)}</div>
            <button type="button" class="emb-mb-btn primary sm" data-mb-preset="${esc(p.id)}" style="justify-content:center;margin-top:4px;">Apply Preset</button>
          </div>`).join('')}
        </div>
      </div>`;

      body.querySelectorAll('[data-mb-preset]').forEach(btn => {
        btn.addEventListener('click', () => {
          const preset = sc.MENU_PRESETS.find(x => x.id === btn.dataset.mbPreset);
          if (!preset) return;
          draft.menu_items = clone(preset.menu_items);
          draft.menu_settings = { ...sc.DEFAULT_MENU_SETTINGS, ...clone(preset.menu_settings) };
          ui.selectedIdx = 0;
          ui.previewOpenMenu = true;
          ui.tab = 'structure';
          renderBody();
        });
      });
    }

    // Tabs
    backdrop.querySelectorAll('[data-mb-tab]').forEach(tabBtn => {
      tabBtn.addEventListener('click', () => {
        ui.tab = tabBtn.dataset.mbTab;
        renderBody();
      });
    });

    // Live Preview Width Slider & Device Buttons
    const slider = $('mb-width-slider');
    slider?.addEventListener('pointerdown', () => $('mb-stage')?.classList.add('is-dragging'));
    window.addEventListener('pointerup', () => $('mb-stage')?.classList.remove('is-dragging'));
    slider?.addEventListener('input', (e) => {
      ui.previewWidth = Number(e.target.value);
      renderPreview();
    });

    backdrop.querySelectorAll('[data-mb-width]').forEach(btn => {
      btn.addEventListener('click', () => {
        ui.previewWidth = Number(btn.dataset.mbWidth);
        if (slider) slider.value = String(ui.previewWidth);
        renderPreview();
      });
    });

    $('mb-toggle-open')?.addEventListener('click', () => {
      ui.previewOpenMenu = !ui.previewOpenMenu;
      renderPreview();
    });

    $('mb-toggle-stage')?.addEventListener('click', (e) => {
      ui.showPreview = !ui.showPreview;
      e.currentTarget.innerHTML = ui.showPreview ? '<i class="fa fa-chevron-up"></i>' : '<i class="fa fa-chevron-down"></i>';
      renderPreview();
    });

    $('mb-apply')?.addEventListener('click', () => {
      if (onApply) {
        onApply({
          menu_items: clone(draft.menu_items),
          menu_settings: clone(draft.menu_settings)
        });
      }
      close();
    });

    renderBody();
  }

  root.EmbroideryMenuBuilder = { open };
})(typeof window !== 'undefined' ? window : this);
