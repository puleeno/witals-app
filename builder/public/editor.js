(function () {
  'use strict';

  const state = {
    config: null,
    pages: [],
    currentPage: null,
    templates: [],
    revisions: [],
    schemes: null,
    siteChrome: null,
    panelMode: 'elements', // 'elements' | 'menu' | 'inspector' | 'settings' | 'history' | 'schemes-color' | 'schemes-typo' | 'pages' | 'header-builder' | 'footer-builder'
    inspectorTab: 'content', // 'content' | 'style' | 'advanced'
    historyTab: 'actions', // 'actions' | 'revisions'
    headerBuilderTab: 'layout', // 'layout' | 'menu' | 'style'
    footerBuilderTab: 'layout', // 'layout' | 'columns' | 'style'
    searchQuery: '',
    selected: null, // { type: 'section'|'column'|'widget', id, sectionId?, columnId? }
    device: 'desktop',
    showPresetPicker: false,
    modalTab: 'remote',
    modalSearch: '',
    dragPayload: null,
    shapeCache: new Map(),
    undoStack: [],
    redoStack: [],
    historyLog: [],
    copiedStyle: null,
    navCollapsed: {},
    widgetUiState: {} // local interactive state (active tab, open accordion, carousel index)
  };

  const els = {};

  function $(id) {
    return document.getElementById(id);
  }

  function uid(prefix) {
    return `${prefix}_${Math.random().toString(36).slice(2, 10)}`;
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeUrl(url) {
    const s = String(url ?? '').trim();
    if (!s) return '#';
    if (s.startsWith('/') || s.startsWith('#') || s.startsWith('https://') || s.startsWith('http://')) {
      return s;
    }
    return '#';
  }

  function sanitizeStyleAttr(raw) {
    const allowed = new Set(['color', 'background-color', 'text-align', 'font-size', 'font-weight', 'font-style', 'text-decoration']);
    const parts = [];
    String(raw || '').split(';').forEach(decl => {
      const idx = decl.indexOf(':');
      if (idx === -1) return;
      const prop = decl.slice(0, idx).trim().toLowerCase();
      const val = decl.slice(idx + 1).trim();
      if (!allowed.has(prop) || !val || /url\s*\(|expression\s*\(|javascript:/i.test(val)) return;
      parts.push(`${prop}: ${val}`);
    });
    return parts.join('; ');
  }

  function sanitizeRichHtml(input) {
    const raw = String(input ?? '');
    if (!raw) return '';
    if (!/[<>]/.test(raw)) return escapeHtml(raw).replace(/\n/g, '<br>');
    const allowedTags = new Set([
      'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'del',
      'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
      'blockquote', 'a', 'span', 'div', 'sub', 'sup', 'code', 'pre', 'hr'
    ]);
    const doc = new DOMParser().parseFromString(raw, 'text/html');
    const cleanNode = (node) => {
      if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent || '');
      if (node.nodeType !== Node.ELEMENT_NODE) return document.createTextNode('');
      const tag = node.tagName.toLowerCase();
      if (['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript'].includes(tag)) {
        return document.createTextNode('');
      }
      if (!allowedTags.has(tag)) {
        const frag = document.createDocumentFragment();
        node.childNodes.forEach(c => frag.appendChild(cleanNode(c)));
        return frag;
      }
      const el = document.createElement(tag);
      if (tag === 'a') {
        const href = node.getAttribute('href');
        if (href) el.setAttribute('href', safeUrl(href));
        if (node.getAttribute('target') === '_blank') {
          el.setAttribute('target', '_blank');
          el.setAttribute('rel', 'noopener noreferrer');
        }
      }
      const style = sanitizeStyleAttr(node.getAttribute('style'));
      if (style) el.setAttribute('style', style);
      node.childNodes.forEach(c => el.appendChild(cleanNode(c)));
      return el;
    };
    const out = document.createElement('div');
    doc.body.childNodes.forEach(c => out.appendChild(cleanNode(c)));
    return out.innerHTML;
  }

  function execRichCommand(cmd, value = null) {
    try {
      document.execCommand(cmd, false, value);
    } catch {
      // ignore unsupported browser commands
    }
  }

  let inlineToolbarEl = null;
  let inlineSavedRange = null;

  function hideInlineToolbar() {
    if (inlineToolbarEl) inlineToolbarEl.remove();
    inlineToolbarEl = null;
  }

  function updateCanvasRichText(widgetId, html) {
    const target = els.canvasInner?.querySelector(`[data-widget-id="${widgetId}"] [data-inline-field="text"]`);
    if (target) {
      target.innerHTML = sanitizeRichHtml(html);
    }
  }

  function showInlineToolbarForSelection(editableEl, secId, colId, widgetId) {
    const sel = window.getSelection();
    if (!sel || sel.isCollapsed || !editableEl.contains(sel.anchorNode)) {
      hideInlineToolbar();
      return;
    }
    const rect = sel.getRangeAt(0).getBoundingClientRect();
    if (!rect.width && !rect.height) {
      hideInlineToolbar();
      return;
    }
    inlineSavedRange = sel.getRangeAt(0).cloneRange();

    if (!inlineToolbarEl) {
      inlineToolbarEl = document.createElement('div');
      inlineToolbarEl.id = 'emb-inline-toolbar';
      inlineToolbarEl.innerHTML = `
        <button type="button" data-cmd="bold" title="Bold"><i class="fa fa-bold"></i></button>
        <button type="button" data-cmd="italic" title="Italic"><i class="fa fa-italic"></i></button>
        <button type="button" data-cmd="underline" title="Underline"><i class="fa fa-underline"></i></button>
        <button type="button" data-cmd="strikeThrough" title="Strikethrough"><i class="fa fa-strikethrough"></i></button>
        <span class="emb-inline-sep"></span>
        <button type="button" data-cmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
        <button type="button" data-cmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Quote"><i class="fa fa-quote-left"></i></button>
        <span class="emb-inline-sep"></span>
        <button type="button" data-cmd="link-toggle" title="Insert Link"><i class="fa fa-link"></i></button>
        <button type="button" data-cmd="unlink" title="Remove Link"><i class="fa fa-chain-broken"></i></button>
        <button type="button" data-cmd="removeFormat" title="Clear Format"><i class="fa fa-eraser"></i></button>
      `;
      document.body.appendChild(inlineToolbarEl);

      inlineToolbarEl.addEventListener('mousedown', (e) => {
        if (e.target.tagName !== 'INPUT') e.preventDefault();
      });

      inlineToolbarEl.querySelectorAll('button[data-cmd]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          const cmd = btn.dataset.cmd;
          if (cmd === 'link-toggle') {
            if (inlineToolbarEl.querySelector('input')) return;
            const input = document.createElement('input');
            input.type = 'url';
            input.placeholder = 'https://... (Enter)';
            inlineToolbarEl.appendChild(input);
            input.focus();
            input.addEventListener('keydown', (ke) => {
              if (ke.key === 'Enter') {
                ke.preventDefault();
                const url = safeUrl(input.value);
                if (inlineSavedRange) {
                  const s = window.getSelection();
                  s.removeAllRanges();
                  s.addRange(inlineSavedRange);
                }
                if (url && url !== '#') execRichCommand('createLink', url);
                input.remove();
                const w = findWidget(secId, colId, widgetId);
                if (w) {
                  w.settings.text = sanitizeRichHtml(editableEl.innerHTML);
                  const panelSurface = $('emb-wysiwyg-surface');
                  if (panelSurface && state.selected?.id === widgetId) panelSurface.innerHTML = w.settings.text;
                }
                hideInlineToolbar();
              } else if (ke.key === 'Escape') {
                input.remove();
              }
            });
            return;
          }
          if (inlineSavedRange) {
            const s = window.getSelection();
            s.removeAllRanges();
            s.addRange(inlineSavedRange);
          }
          execRichCommand(cmd, btn.dataset.val || null);
          const w = findWidget(secId, colId, widgetId);
          if (w) {
            w.settings.text = sanitizeRichHtml(editableEl.innerHTML);
            const panelSurface = $('emb-wysiwyg-surface');
            if (panelSurface && state.selected?.id === widgetId) panelSurface.innerHTML = w.settings.text;
          }
        });
      });
    }

    const top = Math.max(8, rect.top - 42);
    const left = Math.max(290, Math.min(window.innerWidth - 340, rect.left));
    inlineToolbarEl.style.top = `${top}px`;
    inlineToolbarEl.style.left = `${left}px`;
  }

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function showToast(msg) {
    const toast = els.toast;
    toast.textContent = msg;
    toast.classList.remove('emb-hidden');
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => toast.classList.add('emb-hidden'), 2400);
  }

  async function api(url, options = {}) {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
      ...options
    });
    if (!res.ok) {
      const err = await res.json().catch(() => ({ error: 'Request failed' }));
      throw new Error(err.error || `HTTP ${res.status}`);
    }
    return res.json();
  }

  // ---------- History (Undo / Redo) ----------

  function pushHistory(label) {
    if (!state.currentPage) return;
    state.undoStack.push({
      label,
      time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
      elements: clone(state.currentPage.elements)
    });
    if (state.undoStack.length > 40) state.undoStack.shift();
    state.redoStack = [];
    state.historyLog.unshift({
      label,
      time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
      undoIndex: state.undoStack.length - 1
    });
    if (state.historyLog.length > 40) state.historyLog.pop();
  }

  function undo() {
    if (!state.undoStack.length || !state.currentPage) return;
    const prev = state.undoStack.pop();
    state.redoStack.push({ label: prev.label, elements: clone(state.currentPage.elements) });
    state.currentPage.elements = prev.elements;
    renderCanvas();
    if (state.panelMode === 'history') renderPanel();
    if (state.panelMode === 'inspector') renderPanel();
    showToast(`Undid: ${prev.label}`);
  }

  function redo() {
    if (!state.redoStack.length || !state.currentPage) return;
    const next = state.redoStack.pop();
    state.undoStack.push({ label: next.label, elements: clone(state.currentPage.elements) });
    state.currentPage.elements = next.elements;
    renderCanvas();
    if (state.panelMode === 'history') renderPanel();
    if (state.panelMode === 'inspector') renderPanel();
    showToast(`Redid: ${next.label}`);
  }

  // ---------- Element lookup ----------

  function findSection(secId) {
    return (state.currentPage?.elements || []).find(s => s.id === secId) || null;
  }

  function findColumn(secId, colId) {
    const sec = findSection(secId);
    if (!sec) return null;
    return (sec.elements || []).find(c => c.id === colId) || null;
  }

  function findWidget(secId, colId, widgetId) {
    const col = findColumn(secId, colId);
    if (!col) return null;
    return (col.elements || []).find(w => w.id === widgetId) || null;
  }

  function getSelectedNode() {
    if (!state.selected) return null;
    if (state.selected.type === 'section') return findSection(state.selected.id);
    if (state.selected.type === 'column') return findColumn(state.selected.sectionId, state.selected.id);
    if (state.selected.type === 'widget') return findWidget(state.selected.sectionId, state.selected.columnId, state.selected.id);
    return null;
  }

  function getWidgetDef(type) {
    return (state.config?.widgets || []).find(w => w.type === type) || null;
  }

  // ---------- Shape Divider SVG loader ----------

  async function ensureShapeSvg(shapeName, color) {
    if (!shapeName || shapeName === 'none') return '';
    if (!state.shapeCache.has(shapeName)) {
      try {
        const res = await fetch(`/api/shapes/${encodeURIComponent(shapeName)}`);
        if (!res.ok) return '';
        const text = await res.text();
        state.shapeCache.set(shapeName, text);
      } catch {
        return '';
      }
    }
    let svg = state.shapeCache.get(shapeName) || '';
    if (!svg) return '';
    svg = svg.replace(/class="elementor-shape-fill"/g, `style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/class="embroidery-shape-fill"/g, `style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<path\b(?![^>]*style=)/g, `<path style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<polygon\b(?![^>]*style=)/g, `<polygon style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<svg\b/, '<svg preserveAspectRatio="none" ');
    return svg;
  }

  function applyShapeDividersInCanvas() {
    document.querySelectorAll('.emb-shape-divider[data-shape]').forEach(async (div) => {
      const shape = div.dataset.shape;
      const color = div.dataset.color || '#ffffff';
      const height = Number(div.dataset.height) || 40;
      const svg = await ensureShapeSvg(shape, color);
      if (svg) {
        div.innerHTML = svg;
        const svgEl = div.querySelector('svg');
        if (svgEl) {
          svgEl.style.height = `${height}px`;
        }
      }
    });
  }

  // ---------- Operations on page structure ----------

  function addSection(structure = 10) {
    const preset = (state.config?.presets || []).find(p => p.structure === structure) || { structure: 10, cols: [100] };
    pushHistory('Added Section');
    const sec = {
      id: uid('sec'),
      elType: 'section',
      structure: preset.structure,
      settings: {
        background_color: '#ffffff',
        background_gradient: '',
        padding_top: 40,
        padding_bottom: 40,
        padding_left: 24,
        padding_right: 24,
        content_width: 'boxed'
      },
      elements: preset.cols.map(w => ({
        id: uid('col'),
        elType: 'column',
        width: w,
        settings: { padding: 12 },
        elements: []
      }))
    };
    state.currentPage.elements.push(sec);
    state.showPresetPicker = false;
    state.selected = { type: 'section', id: sec.id };
    state.panelMode = 'inspector';
    state.inspectorTab = 'style';
    renderCanvas();
    renderPanel();
  }

  function duplicateSection(secId) {
    const idx = state.currentPage.elements.findIndex(s => s.id === secId);
    if (idx === -1) return;
    pushHistory('Duplicated Section');
    const copy = clone(state.currentPage.elements[idx]);
    copy.id = uid('sec');
    copy.elements.forEach(c => {
      c.id = uid('col');
      c.elements.forEach(w => { w.id = uid('w'); });
    });
    state.currentPage.elements.splice(idx + 1, 0, copy);
    renderCanvas();
    showToast('Section duplicated');
  }

  function deleteSection(secId) {
    pushHistory('Deleted Section');
    state.currentPage.elements = state.currentPage.elements.filter(s => s.id !== secId);
    if (state.selected && (state.selected.id === secId || state.selected.sectionId === secId)) {
      state.selected = null;
      state.panelMode = 'elements';
    }
    renderCanvas();
    renderPanel();
  }

  function moveSection(secId, delta) {
    const arr = state.currentPage.elements;
    const idx = arr.findIndex(s => s.id === secId);
    const nextIdx = idx + delta;
    if (idx === -1 || nextIdx < 0 || nextIdx >= arr.length) return;
    pushHistory('Reordered Section');
    const [item] = arr.splice(idx, 1);
    arr.splice(nextIdx, 0, item);
    renderCanvas();
  }

  function insertWidgetIntoColumn(widgetType, secId, colId, index = null) {
    const def = getWidgetDef(widgetType);
    if (!def) return;
    const col = findColumn(secId, colId);
    if (!col) return;
    pushHistory(`Added ${def.title}`);
    const widget = {
      id: uid('w'),
      elType: 'widget',
      widgetType,
      settings: clone(def.defaults)
    };
    if (index === null || index < 0 || index > col.elements.length) {
      col.elements.push(widget);
    } else {
      col.elements.splice(index, 0, widget);
    }
    state.selected = { type: 'widget', id: widget.id, sectionId: secId, columnId: colId };
    state.panelMode = 'inspector';
    state.inspectorTab = 'content';
    renderCanvas();
    renderPanel();
  }

  function quickAddWidget(widgetType) {
    if (!state.currentPage.elements.length) {
      addSection(10);
    }
    let targetSec = state.currentPage.elements[state.currentPage.elements.length - 1];
    let targetCol = targetSec.elements[0];
    if (state.selected) {
      if (state.selected.type === 'column') {
        targetSec = findSection(state.selected.sectionId) || targetSec;
        targetCol = findColumn(state.selected.sectionId, state.selected.id) || targetCol;
      } else if (state.selected.type === 'widget') {
        targetSec = findSection(state.selected.sectionId) || targetSec;
        targetCol = findColumn(state.selected.sectionId, state.selected.columnId) || targetCol;
      } else if (state.selected.type === 'section') {
        targetSec = findSection(state.selected.id) || targetSec;
        targetCol = targetSec.elements[0];
      }
    }
    if (targetSec && targetCol) {
      insertWidgetIntoColumn(widgetType, targetSec.id, targetCol.id);
    }
  }

  function duplicateWidget(secId, colId, widgetId) {
    const col = findColumn(secId, colId);
    if (!col) return;
    const idx = col.elements.findIndex(w => w.id === widgetId);
    if (idx === -1) return;
    pushHistory('Duplicated Widget');
    const copy = clone(col.elements[idx]);
    copy.id = uid('w');
    col.elements.splice(idx + 1, 0, copy);
    renderCanvas();
  }

  function deleteWidget(secId, colId, widgetId) {
    const col = findColumn(secId, colId);
    if (!col) return;
    pushHistory('Deleted Widget');
    col.elements = col.elements.filter(w => w.id !== widgetId);
    if (state.selected?.id === widgetId) {
      state.selected = null;
      state.panelMode = 'elements';
    }
    renderCanvas();
    renderPanel();
  }

  function moveWidgetBetween(fromSec, fromCol, widgetId, toSec, toCol) {
    const src = findColumn(fromSec, fromCol);
    const dst = findColumn(toSec, toCol);
    if (!src || !dst) return;
    const idx = src.elements.findIndex(w => w.id === widgetId);
    if (idx === -1) return;
    pushHistory('Moved Widget');
    const [item] = src.elements.splice(idx, 1);
    dst.elements.push(item);
    state.selected = { type: 'widget', id: item.id, sectionId: toSec, columnId: toCol };
    renderCanvas();
    renderPanel();
  }

  function moveWidgetInColumn(secId, colId, widgetId, delta) {
    const col = findColumn(secId, colId);
    if (!col) return;
    const idx = col.elements.findIndex(w => w.id === widgetId);
    const nextIdx = idx + delta;
    if (idx === -1 || nextIdx < 0 || nextIdx >= col.elements.length) return;
    pushHistory('Reordered Widget');
    const [item] = col.elements.splice(idx, 1);
    col.elements.splice(nextIdx, 0, item);
    renderCanvas();
    if (state.panelMode === 'navigator') renderPanel();
  }

  const WIDGET_STYLE_KEYS = [
    'title_color', 'text_color', 'background_color', 'primary_color',
    'number_color', 'bar_color', 'icon_color', 'color', 'accent_color',
    'font_family', 'font_size', 'font_weight', 'align',
    'border_radius', 'width', 'size', 'animation', 'responsive'
  ];

  function copyWidgetStyle(w) {
    if (!w || !w.settings) return;
    const style = {};
    WIDGET_STYLE_KEYS.forEach((k) => {
      if (Object.prototype.hasOwnProperty.call(w.settings, k) && w.settings[k] !== undefined) {
        style[k] = clone(w.settings[k]);
      }
    });
    state.copiedStyle = { widgetType: w.widgetType, style };
    const def = getWidgetDef(w.widgetType);
    showToast(`Copied style from ${def ? def.title : w.widgetType}`);
    renderCanvas();
  }

  function pasteWidgetStyle(w) {
    if (!w || !state.copiedStyle) {
      showToast('Copy a widget style first');
      return;
    }
    const srcStyle = state.copiedStyle.style || {};
    const targetSettings = w.settings || (w.settings = {});
    const compatibleKeys = Object.keys(srcStyle).filter((k) => {
      if (k === 'responsive' || k === 'animation') return true;
      return Object.prototype.hasOwnProperty.call(targetSettings, k) || state.copiedStyle.widgetType === w.widgetType;
    });
    if (!compatibleKeys.length) {
      showToast('No matching style properties to paste');
      return;
    }
    pushHistory('Pasted Widget Style');
    compatibleKeys.forEach((k) => {
      targetSettings[k] = clone(srcStyle[k]);
    });
    renderCanvas();
    if (state.panelMode === 'inspector') renderPanel();
    showToast('Pasted widget style');
  }

  async function saveSectionAsBlock(secId) {
    const sec = findSection(secId);
    if (!sec) return;
    const copy = clone(sec);
    copy.id = uid('sec');
    let inferredTitle = '';
    (copy.elements || []).forEach((col) => {
      col.id = uid('col');
      (col.elements || []).forEach((w) => {
        w.id = uid('w');
        if (!inferredTitle && w.widgetType === 'heading' && w.settings?.title) {
          inferredTitle = String(w.settings.title).trim().slice(0, 48);
        }
      });
    });
    const blockCount = (state.templates || []).filter(t => t.type === 'section').length + 1;
    const title = inferredTitle || `Section Block #${blockCount}`;
    try {
      await api('/api/templates', {
        method: 'POST',
        body: JSON.stringify({
          title,
          type: 'section',
          description: `Saved section block (${(copy.elements || []).length} col)`,
          elements: [copy]
        })
      });
      await loadTemplates();
      showToast(`Saved block "${title}" to Template Library`);
    } catch (err) {
      showToast(`Could not save block: ${err.message}`);
    }
  }

  // ---------- Widget Rendering inside Canvas ----------

  function renderWidgetBody(w) {
    const s = w.settings || {};
    const anim = s.animation && s.animation !== 'none' ? `animated ${escapeHtml(s.animation)}` : '';

    switch (w.widgetType) {
      case 'heading': {
        const tag = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'].includes(s.header_size) ? s.header_size : 'h2';
        const style = `text-align:${escapeHtml(s.align || 'left')};color:${escapeHtml(s.title_color || '#495157')};font-family:'${escapeHtml(s.font_family || 'Roboto')}',sans-serif;font-size:${Number(s.font_size) || 28}px;font-weight:${escapeHtml(s.font_weight || '600')};margin:0;line-height:1.25;`;
        return `<${tag} class="${anim}" contenteditable="true" data-inline-field="title" style="${style}">${escapeHtml(s.title)}</${tag}>`;
      }
      case 'text-editor': {
        const style = `text-align:${escapeHtml(s.align || 'left')};color:${escapeHtml(s.text_color || '#6d7882')};font-size:${Number(s.font_size) || 15}px;line-height:${Number(s.line_height) || 1.65};`;
        return `<div class="emb-richtext ${anim}" contenteditable="true" data-inline-field="text" style="${style}">${sanitizeRichHtml(s.text)}</div>`;
      }
      case 'image': {
        return `<figure class="${anim}" style="text-align:${escapeHtml(s.align || 'center')};margin:0;">
          <img src="${escapeHtml(safeUrl(s.url))}" alt="${escapeHtml(s.alt || '')}" style="max-width:100%;width:${Number(s.width) || 100}%;border-radius:${Number(s.border_radius) || 0}px;" loading="lazy" />
          ${s.caption ? `<figcaption style="font-size:12px;color:#818a91;margin-top:6px;">${escapeHtml(s.caption)}</figcaption>` : ''}
        </figure>`;
      }
      case 'video': {
        const embedUrl = normalizeVideoEmbed(s.url);
        return `<div class="${anim}" style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:3px;background:#000;">
          <iframe src="${escapeHtml(embedUrl)}" title="Video preview" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen loading="lazy"></iframe>
        </div>`;
      }
      case 'button': {
        const padMap = { sm: '8px 16px', md: '12px 24px', lg: '16px 34px' };
        const pad = padMap[s.size] || padMap.md;
        return `<div class="${anim}" style="text-align:${escapeHtml(s.align || 'left')};">
          <a href="${escapeHtml(safeUrl(s.link))}" onclick="return false;" style="display:inline-block;background:${escapeHtml(s.background_color || '#39b54a')};color:${escapeHtml(s.text_color || '#ffffff')};padding:${pad};border-radius:${Number(s.border_radius) || 3}px;text-decoration:none;font-size:15px;font-weight:500;">${escapeHtml(s.text || 'Button')}</a>
        </div>`;
      }
      case 'divider':
        return `<div style="padding:${Number(s.gap) || 15}px 0;text-align:${escapeHtml(s.align || 'center')};"><span style="display:inline-block;width:${Number(s.width) || 100}%;border-top:${Number(s.weight) || 1}px ${escapeHtml(s.style || 'solid')} ${escapeHtml(s.color || '#d5dadf')};"></span></div>`;
      case 'spacer':
        return `<div style="height:${Number(s.space) || 40}px;position:relative;"><span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:10px;color:#c2cbd2;pointer-events:none;">${Number(s.space) || 40}px</span></div>`;
      case 'google_maps': {
        const q = encodeURIComponent(s.address || 'London Eye, London');
        const zoom = Number(s.zoom) || 12;
        return `<iframe title="Map" loading="lazy" style="width:100%;height:${Number(s.height) || 240}px;border:0;border-radius:3px;display:block;" src="https://maps.google.com/maps?q=${q}&t=m&z=${zoom}&output=embed&iwloc=near"></iframe>`;
      }
      case 'icon':
        return `<div class="${anim}" style="text-align:${escapeHtml(s.align || 'center')};font-size:${Number(s.size) || 48}px;color:${escapeHtml(s.primary_color || '#B7084E')};line-height:1;"><i class="${escapeHtml(s.icon || 'fa fa-star')}"></i></div>`;
      case 'icon-box': {
        const isRow = s.position === 'left';
        return `<div class="${anim}" style="display:${isRow ? 'flex' : 'block'};gap:14px;align-items:flex-start;text-align:${isRow ? 'left' : escapeHtml(s.align || 'center')};padding:8px;">
          <div style="font-size:36px;color:${escapeHtml(s.primary_color || '#B7084E')};margin-bottom:${isRow ? 0 : 12}px;flex-shrink:0;"><i class="${escapeHtml(s.icon || 'fa fa-bolt')}"></i></div>
          <div>
            <h3 style="margin:0 0 8px;font-size:19px;font-weight:600;color:${escapeHtml(s.title_color || '#495157')};">${escapeHtml(s.title_text)}</h3>
            <p style="margin:0;font-size:14px;line-height:1.6;color:${escapeHtml(s.text_color || '#6d7882')};">${escapeHtml(s.description_text)}</p>
          </div>
        </div>`;
      }
      case 'image-box':
        return `<div class="${anim}" style="text-align:${escapeHtml(s.align || 'center')};padding:4px;">
          <img src="${escapeHtml(safeUrl(s.image))}" alt="${escapeHtml(s.title_text)}" style="max-width:100%;border-radius:3px;margin-bottom:12px;" loading="lazy" />
          <h3 style="margin:0 0 8px;font-size:19px;font-weight:600;color:${escapeHtml(s.title_color || '#495157')};">${escapeHtml(s.title_text)}</h3>
          <p style="margin:0;font-size:14px;line-height:1.6;color:${escapeHtml(s.text_color || '#6d7882')};">${escapeHtml(s.description_text)}</p>
        </div>`;
      case 'image-gallery': {
        const cols = Math.max(1, Math.min(6, Number(s.columns) || 3));
        const gap = Number(s.gap) || 10;
        const imgs = Array.isArray(s.images) ? s.images : [];
        return `<div style="display:grid;grid-template-columns:repeat(${cols},1fr);gap:${gap}px;">
          ${imgs.map(url => `<img src="${escapeHtml(safeUrl(url))}" alt="Gallery item" style="width:100%;height:110px;object-fit:cover;border-radius:2px;display:block;" loading="lazy" />`).join('')}
        </div>`;
      }
      case 'image-carousel': {
        const slides = Array.isArray(s.slides) && s.slides.length ? s.slides : [{ image: '/assets/images/placeholder.png', caption: 'Slide 1' }];
        const activeIdx = (state.widgetUiState[w.id]?.slide || 0) % slides.length;
        const active = slides[activeIdx];
        return `<div class="emb-carousel" data-carousel-id="${escapeHtml(w.id)}">
          <img src="${escapeHtml(safeUrl(active.image))}" alt="${escapeHtml(active.caption || '')}" />
          ${active.caption ? `<div class="emb-carousel-caption">${escapeHtml(active.caption)} (${activeIdx + 1}/${slides.length})</div>` : ''}
          ${s.show_arrows !== false && slides.length > 1 ? `
            <button type="button" class="emb-carousel-nav prev" data-carousel-step="-1" data-widget-id="${escapeHtml(w.id)}"><i class="fa fa-chevron-left"></i></button>
            <button type="button" class="emb-carousel-nav next" data-carousel-step="1" data-widget-id="${escapeHtml(w.id)}"><i class="fa fa-chevron-right"></i></button>
          ` : ''}
        </div>`;
      }
      case 'banner-slider': {
        if (!window.EmbroideryBannerSlider) {
          return `<div style="padding:20px;background:#1f2937;color:#fff;border-radius:4px;">Banner Slider</div>`;
        }
        const initialIdx = state.widgetUiState[w.id]?.bannerSlide || 0;
        return window.EmbroideryBannerSlider.renderMarkup(s, { id: w.id, initialIndex: initialIdx });
      }
      case 'icon-list':
        return `<ul style="list-style:none;padding:0;margin:0;">
          ${(s.items || []).map(it => `<li style="display:flex;align-items:center;gap:10px;margin-bottom:${Number(s.space_between) || 8}px;color:${escapeHtml(s.text_color || '#55595c')};font-size:15px;">
            <i class="${escapeHtml(it.icon || 'fa fa-check')}" style="color:${escapeHtml(s.icon_color || '#39b54a')};"></i>
            <span>${escapeHtml(it.text)}</span>
          </li>`).join('')}
        </ul>`;
      case 'counter':
        return `<div class="${anim}" style="text-align:center;padding:12px;">
          <div style="font-size:52px;font-weight:700;color:${escapeHtml(s.number_color || '#B7084E')};line-height:1.1;">${escapeHtml(s.prefix || '')}${Number(s.ending_number) || 0}${escapeHtml(s.suffix || '')}</div>
          <div style="font-size:15px;color:${escapeHtml(s.title_color || '#55595c')};margin-top:6px;">${escapeHtml(s.title || '')}</div>
        </div>`;
      case 'progress': {
        const pct = Math.max(0, Math.min(100, Number(s.percent) || 0));
        return `<div class="${anim}" style="margin-bottom:6px;">
          <div style="font-size:13px;font-weight:500;color:#495157;margin-bottom:6px;">${escapeHtml(s.title || '')}</div>
          <div style="background:${escapeHtml(s.bar_bg_color || '#eceeef')};height:30px;border-radius:3px;overflow:hidden;">
            <div style="width:${pct}%;background:${escapeHtml(s.bar_color || '#39b54a')};color:#fff;height:100%;display:flex;align-items:center;justify-content:space-between;padding:0 12px;font-size:12px;transition:width 0.3s ease;">
              <span>${escapeHtml(s.inner_text || '')}</span>
              <span>${pct}%</span>
            </div>
          </div>
        </div>`;
      }
      case 'testimonial':
        return `<div class="${anim}" style="text-align:${escapeHtml(s.align || 'center')};padding:12px;">
          <p style="font-style:italic;font-size:16px;line-height:1.65;color:#55595c;margin:0 0 16px;">"${escapeHtml(s.content || '')}"</p>
          <div style="display:inline-flex;align-items:center;gap:12px;text-align:left;">
            <img src="${escapeHtml(safeUrl(s.image))}" alt="${escapeHtml(s.name)}" style="width:48px;height:48px;border-radius:50%;object-fit:cover;" />
            <div>
              <div style="font-weight:700;font-size:14px;color:#495157;">${escapeHtml(s.name || '')}</div>
              <div style="font-size:12px;color:#818a91;">${escapeHtml(s.job || '')}</div>
            </div>
          </div>
        </div>`;
      case 'tabs': {
        const tabs = Array.isArray(s.tabs) && s.tabs.length ? s.tabs : [{ tab_title: 'Tab 1', tab_content: '' }];
        const activeIdx = Math.min(state.widgetUiState[w.id]?.tab || 0, tabs.length - 1);
        return `<div style="--emb-tab-accent:${escapeHtml(s.accent_color || '#B7084E')};">
          <div class="emb-tabs-headers">
            ${tabs.map((t, i) => `<button type="button" class="emb-tabs-header-btn ${i === activeIdx ? 'active' : ''}" data-tab-idx="${i}" data-widget-id="${escapeHtml(w.id)}">${escapeHtml(t.tab_title)}</button>`).join('')}
          </div>
          <div class="emb-tabs-panel">${escapeHtml(tabs[activeIdx].tab_content)}</div>
        </div>`;
      }
      case 'accordion': {
        const items = Array.isArray(s.items) ? s.items : [];
        const openIdx = state.widgetUiState[w.id]?.acc ?? 0;
        return `<div>
          ${items.map((it, i) => `<div class="emb-acc-item">
            <button type="button" class="emb-acc-title ${i === openIdx ? 'active' : ''}" style="color:${escapeHtml(s.accent_color || '#495157')};" data-acc-idx="${i}" data-widget-id="${escapeHtml(w.id)}">
              <span>${escapeHtml(it.title)}</span>
              <i class="fa ${i === openIdx ? 'fa-minus' : 'fa-plus'}"></i>
            </button>
            ${i === openIdx ? `<div class="emb-acc-body">${escapeHtml(it.content)}</div>` : ''}
          </div>`).join('')}
        </div>`;
      }
      case 'toggle': {
        const items = Array.isArray(s.items) ? s.items : [];
        const openSet = state.widgetUiState[w.id]?.toggle || { 0: true };
        return `<div>
          ${items.map((it, i) => `<div class="emb-acc-item">
            <button type="button" class="emb-acc-title ${openSet[i] ? 'active' : ''}" style="color:${escapeHtml(s.accent_color || '#495157')};" data-toggle-idx="${i}" data-widget-id="${escapeHtml(w.id)}">
              <span>${escapeHtml(it.title)}</span>
              <i class="fa ${openSet[i] ? 'fa-caret-down' : 'fa-caret-right'}"></i>
            </button>
            ${openSet[i] ? `<div class="emb-acc-body">${escapeHtml(it.content)}</div>` : ''}
          </div>`).join('')}
        </div>`;
      }
      case 'social-icons': {
        const radius = s.shape === 'circle' ? '50%' : s.shape === 'square' ? '0px' : '4px';
        const box = (Number(s.size) || 18) + 18;
        return `<div style="text-align:${escapeHtml(s.align || 'center')};">
          ${(s.items || []).map(it => `<a href="${escapeHtml(safeUrl(it.url))}" onclick="return false;" style="display:inline-flex;align-items:center;justify-content:center;width:${box}px;height:${box}px;margin:0 4px;background:${escapeHtml(it.color || '#495157')};color:#fff;border-radius:${radius};font-size:${Number(s.size) || 18}px;text-decoration:none;"><i class="${escapeHtml(it.icon || 'fa fa-share-alt')}"></i></a>`).join('')}
        </div>`;
      }
      case 'alert': {
        const map = {
          info: { bg: '#d9edf7', border: '#bce8f1', text: '#31708f' },
          success: { bg: '#dff0d8', border: '#d6e9c6', text: '#3c763d' },
          warning: { bg: '#fcf8e3', border: '#faebcc', text: '#8a6d3b' },
          danger: { bg: '#f2dede', border: '#ebccd1', text: '#a94442' }
        };
        const pal = map[s.alert_type] || map.info;
        return `<div style="padding:14px 18px;background:${pal.bg};border-left:5px solid ${pal.border};color:${pal.text};border-radius:2px;position:relative;">
          <div style="font-weight:700;font-size:14px;margin-bottom:4px;">${escapeHtml(s.alert_title || '')}</div>
          <div style="font-size:13px;line-height:1.5;">${escapeHtml(s.alert_description || '')}</div>
          ${s.show_dismiss ? `<span style="position:absolute;top:10px;right:12px;opacity:0.6;font-size:16px;">&times;</span>` : ''}
        </div>`;
      }
      case 'audio':
        return `<div style="display:flex;align-items:center;gap:14px;background:#f7f7f7;border:1px solid #d5dadf;padding:14px 16px;border-radius:3px;">
          <div style="width:44px;height:44px;background:#ff8800;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><i class="fa fa-soundcloud"></i></div>
          <div style="overflow:hidden;">
            <div style="font-weight:600;color:#495157;font-size:14px;">${escapeHtml(s.title || 'SoundCloud Track')}</div>
            <div style="font-size:11px;color:#818a91;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(s.url || '')}</div>
          </div>
        </div>`;
      case 'html':
        return `<iframe sandbox="" title="Custom HTML" style="width:100%;min-height:80px;border:0;display:block;" srcdoc="${escapeHtml(s.html || '')}"></iframe>`;
      case 'menu-anchor':
        return `<div id="${escapeHtml(s.anchor || '')}" style="padding:4px 8px;background:#f7f7f7;border:1px dashed #c2cbd2;font-size:11px;color:#818a91;text-align:center;"><i class="eicon-anchor"></i> Anchor: #${escapeHtml(s.anchor || '')}</div>`;
      case 'shortcode':
        return `<div style="padding:10px 14px;background:#f7f7f7;border:1px solid #d5dadf;font-family:monospace;font-size:13px;color:#495157;">${escapeHtml(s.shortcode || '')}</div>`;
      default:
        return `<div>[${escapeHtml(w.widgetType)}]</div>`;
    }
  }

  function normalizeVideoEmbed(url) {
    const raw = String(url || '').trim();
    const ytMatch = raw.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{6,})/);
    if (ytMatch) return `https://www.youtube.com/embed/${ytMatch[1]}`;
    const vimeoMatch = raw.match(/vimeo\.com\/(\d+)/);
    if (vimeoMatch) return `https://player.vimeo.com/video/${vimeoMatch[1]}`;
    if (raw.startsWith('https://www.youtube.com/embed/') || raw.startsWith('https://player.vimeo.com/')) return raw;
    return 'https://www.youtube.com/embed/XHOmBV4js_E';
  }

  // ---------- Canvas Rendering ----------

  function ensureSiteChrome() {
    if (!state.siteChrome) {
      const api = window.EmbroiderySiteChrome;
      state.siteChrome = {
        header: JSON.parse(JSON.stringify(api?.DEFAULT_HEADER || {})),
        footer: JSON.parse(JSON.stringify(api?.DEFAULT_FOOTER || {}))
      };
    }
    return state.siteChrome;
  }

  function renderSiteChromeInCanvas() {
    const sc = window.EmbroiderySiteChrome;
    if (!sc || !state.currentPage || !els.canvasScroll) return;
    const chrome = ensureSiteChrome();

    if (!els.canvasHeader) {
      els.canvasHeader = document.getElementById('embroidery-canvas-header');
      if (!els.canvasHeader) {
        els.canvasHeader = document.createElement('div');
        els.canvasHeader.id = 'embroidery-canvas-header';
        els.canvasScroll.insertBefore(els.canvasHeader, els.canvasInner);
      }
    }
    if (!els.canvasFooter) {
      els.canvasFooter = document.getElementById('embroidery-canvas-footer');
      if (!els.canvasFooter) {
        els.canvasFooter = document.createElement('div');
        els.canvasFooter.id = 'embroidery-canvas-footer';
        const ref = els.addSectionHost && els.addSectionHost.parentNode === els.canvasScroll
          ? els.addSectionHost.nextSibling
          : null;
        els.canvasScroll.insertBefore(els.canvasFooter, ref);
      }
    }

    const effectiveHeader = state.currentPage.settings?.header_override
      ? { ...(chrome.header || {}), ...state.currentPage.settings.header_override }
      : (chrome.header || {});
    const effectiveFooter = state.currentPage.settings?.footer_override
      ? { ...(chrome.footer || {}), ...state.currentPage.settings.footer_override }
      : (chrome.footer || {});

    const showHeader = state.currentPage.settings?.show_header !== false && effectiveHeader.enabled !== false;
    if (showHeader) {
      const selectedClass = state.panelMode === 'header-builder' ? ' selected' : '';
      els.canvasHeader.innerHTML = `<div class="emb-canvas-chrome-wrap${selectedClass}" data-chrome-zone="header">
        <button type="button" class="emb-chrome-edit-badge" data-edit-chrome="header" title="Edit Site Header"><i class="fa fa-bars"></i> Edit Header</button>
        ${sc.renderHeader(effectiveHeader)}
      </div>`;
      els.canvasHeader.style.display = '';
      els.canvasHeader.querySelector('[data-edit-chrome="header"]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        state.panelMode = 'header-builder';
        renderPanel();
        renderSiteChromeInCanvas();
      });
      els.canvasHeader.querySelector('.emb-canvas-chrome-wrap')?.addEventListener('click', (e) => {
        if (e.target.closest('[data-emb-burger]')) return;
        e.preventDefault();
        state.panelMode = 'header-builder';
        renderPanel();
        renderSiteChromeInCanvas();
      });
    } else {
      els.canvasHeader.innerHTML = '';
      els.canvasHeader.style.display = 'none';
    }

    const showFooter = state.currentPage.settings?.show_footer !== false && effectiveFooter.enabled !== false;
    if (showFooter) {
      const selectedClass = state.panelMode === 'footer-builder' ? ' selected' : '';
      els.canvasFooter.innerHTML = `<div class="emb-canvas-chrome-wrap${selectedClass}" data-chrome-zone="footer">
        <button type="button" class="emb-chrome-edit-badge" data-edit-chrome="footer" title="Edit Site Footer"><i class="fa fa-columns"></i> Edit Footer</button>
        ${sc.renderFooter(effectiveFooter)}
      </div>`;
      els.canvasFooter.style.display = '';
      els.canvasFooter.querySelector('[data-edit-chrome="footer"]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        state.panelMode = 'footer-builder';
        renderPanel();
        renderSiteChromeInCanvas();
      });
      els.canvasFooter.querySelector('.emb-canvas-chrome-wrap')?.addEventListener('click', (e) => {
        e.preventDefault();
        state.panelMode = 'footer-builder';
        renderPanel();
        renderSiteChromeInCanvas();
      });
    } else {
      els.canvasFooter.innerHTML = '';
      els.canvasFooter.style.display = 'none';
    }

    if (typeof sc.initAll === 'function') {
      sc.initAll(els.canvasHeader, els.canvasScroll);
    }
  }

  function renderCanvas() {
    if (!state.currentPage) return;
    if (window.EmbroideryBannerSlider?.destroyAll) {
      window.EmbroideryBannerSlider.destroyAll(els.canvasInner);
    }
    const scrollEl = els.canvasScroll;
    scrollEl.style.background = state.currentPage.settings?.page_background || '#ffffff';
    renderSiteChromeInCanvas();

    const dev = state.device || 'desktop';
    const isHiddenOnDev = (st) => Boolean(st?.hidden || (dev === 'desktop' && st?.hide_desktop) || (dev === 'tablet' && st?.hide_tablet) || (dev === 'mobile' && st?.hide_mobile));

    const sectionsHtml = (state.currentPage.elements || []).map(sec => {
      const s = sec.settings || {};
      const rPad = (dev !== 'desktop' && s.responsive?.[dev]) ? s.responsive[dev] : {};
      const pTop = rPad.padding_top ?? s.padding_top ?? 40;
      const pRight = rPad.padding_right ?? s.padding_right ?? 24;
      const pBottom = rPad.padding_bottom ?? s.padding_bottom ?? 40;
      const pLeft = rPad.padding_left ?? s.padding_left ?? 24;
      const bgStyle = s.background_gradient
        ? `background:linear-gradient(135deg, ${escapeHtml(s.background_color || '#495157')} 0%, ${escapeHtml(s.background_gradient)} 100%);`
        : `background:${escapeHtml(s.background_color || 'transparent')};`;
      const padStyle = `padding:${Number(pTop)}px ${Number(pRight)}px ${Number(pBottom)}px ${Number(pLeft)}px;`;
      const isSelected = state.selected?.type === 'section' && state.selected.id === sec.id;
      const secHidden = isHiddenOnDev(s) ? ' emb-is-hidden' : '';

      const topShape = s.shape_divider_top && s.shape_divider_top !== 'none'
        ? `<div class="emb-shape-divider top ${s.shape_divider_top_flip ? 'flip' : ''}" data-shape="${escapeHtml(s.shape_divider_top)}" data-color="${escapeHtml(s.shape_divider_top_color || '#ffffff')}" data-height="${Number(s.shape_divider_top_height) || 40}"></div>`
        : '';
      const bottomShape = s.shape_divider_bottom && s.shape_divider_bottom !== 'none'
        ? `<div class="emb-shape-divider bottom ${s.shape_divider_bottom_flip ? 'flip' : ''}" data-shape="${escapeHtml(s.shape_divider_bottom)}" data-color="${escapeHtml(s.shape_divider_bottom_color || '#ffffff')}" data-height="${Number(s.shape_divider_bottom_height) || 40}"></div>`
        : '';

      const colsArr = sec.elements || [];
      const colsHtml = colsArr.map((col, colIdx) => {
        const colSelected = state.selected?.type === 'column' && state.selected.id === col.id;
        const colHidden = isHiddenOnDev(col.settings) ? ' emb-is-hidden' : '';
        const widgetsHtml = (col.elements || []).map(w => {
          const wSelected = state.selected?.type === 'widget' && state.selected.id === w.id;
          const wHidden = isHiddenOnDev(w.settings) ? ' emb-is-hidden' : '';
          const devFs = (dev !== 'desktop' && w.settings?.responsive?.[dev]?.font_size) ? w.settings.responsive[dev].font_size : null;
          const effectiveW = devFs ? { ...w, settings: { ...w.settings, font_size: Number(devFs) } } : w;
          const builderBadge = w.widgetType === 'banner-slider'
            ? `<button type="button" class="emb-banner-builder-badge" data-action="open-banner-builder" title="Open Banner Slider Builder"><i class="fa fa-sliders"></i> Slider Builder</button>`
            : '';
          const pasteBtn = state.copiedStyle && state.copiedStyle.widgetType === w.widgetType
            ? `<button type="button" data-action="paste-style" title="Paste Style"><i class="fa fa-clipboard"></i></button>`
            : '';
          return `<div class="emb-canvas-widget ${wSelected ? 'selected' : ''}${wHidden}" draggable="true" data-widget-id="${escapeHtml(w.id)}" data-section-id="${escapeHtml(sec.id)}" data-column-id="${escapeHtml(col.id)}">
            ${builderBadge}
            <div class="emb-widget-actions">
              <button type="button" data-action="edit-widget" title="Edit"><i class="eicon-edit"></i></button>
              <button type="button" data-action="copy-style" title="Copy Style"><i class="fa fa-paint-brush"></i></button>
              ${pasteBtn}
              <button type="button" data-action="dup-widget" title="Duplicate"><i class="eicon-clone"></i></button>
              <button type="button" data-action="del-widget" title="Delete"><i class="eicon-close"></i></button>
            </div>
            ${renderWidgetBody(effectiveW)}
          </div>`;
        }).join('');

        const resizerHtml = (colIdx < colsArr.length - 1)
          ? `<div class="emb-col-resizer" data-resize-sec="${escapeHtml(sec.id)}" data-resize-idx="${colIdx}" title="Drag to resize columns"></div>`
          : '';

        return `<div class="emb-canvas-column ${colSelected ? 'selected' : ''}${colHidden}" style="flex:0 0 ${Number(col.width) || 100}%;max-width:${Number(col.width) || 100}%;padding:${Number(col.settings?.padding) ?? 12}px;background:${escapeHtml(col.settings?.background_color || 'transparent')};" data-column-id="${escapeHtml(col.id)}" data-section-id="${escapeHtml(sec.id)}">
          <button type="button" class="emb-col-badge" data-action="edit-col" data-section-id="${escapeHtml(sec.id)}" data-column-id="${escapeHtml(col.id)}" title="Edit Column"><i class="eicon-column"></i></button>
          ${widgetsHtml || `<div class="emb-col-empty" data-action="col-empty" title="Add Widget"><i class="eicon-plus"></i></div>`}
          ${resizerHtml}
        </div>`;
      }).join('');

      return `<div class="emb-canvas-section ${isSelected ? 'selected' : ''}${secHidden}" style="${bgStyle}${padStyle}" data-section-id="${escapeHtml(sec.id)}">
        <div class="emb-section-handle">
          <button type="button" class="emb-handle-btn" data-action="move-sec-up" title="Move Up"><i class="fa fa-arrow-up"></i></button>
          <button type="button" class="emb-handle-btn" data-action="move-sec-down" title="Move Down"><i class="fa fa-arrow-down"></i></button>
          <button type="button" class="emb-handle-btn" data-action="edit-sec" title="Edit Section"><i class="eicon-section"></i></button>
          <button type="button" class="emb-handle-btn" data-action="save-sec-block" title="Save Section as Block"><i class="fa fa-bookmark"></i></button>
          <button type="button" class="emb-handle-btn" data-action="dup-sec" title="Duplicate Section"><i class="eicon-clone"></i></button>
          <button type="button" class="emb-handle-btn" data-action="del-sec" title="Delete Section"><i class="eicon-close"></i></button>
        </div>
        ${topShape}
        <div class="emb-section-container ${s.content_width === 'full' ? '' : 'boxed'}">${colsHtml}</div>
        ${bottomShape}
      </div>`;
    }).join('');

    els.canvasInner.innerHTML = sectionsHtml;
    renderAddSectionHost();
    applyShapeDividersInCanvas();
    bindCanvasEvents();
    if (window.EmbroideryBannerSlider?.initAll) {
      window.EmbroideryBannerSlider.initAll(els.canvasInner, (node) => {
        const wid = node.getAttribute('data-ebs-id');
        return {
          initialIndex: state.widgetUiState[wid]?.bannerSlide || 0,
          onSlideChange: (idx) => {
            if (wid) {
              state.widgetUiState[wid] = { ...(state.widgetUiState[wid] || {}), bannerSlide: idx };
            }
          }
        };
      });
    }
  }

  function renderAddSectionHost() {
    if (!state.showPresetPicker) {
      els.addSectionHost.innerHTML = `<div class="emb-add-section-box">
        <button type="button" class="emb-add-circle-btn plus" id="btn-open-presets" title="Add New Section"><i class="eicon-plus"></i></button>
        <button type="button" class="emb-add-circle-btn folder" id="btn-open-templates" title="Add Template"><i class="eicon-folder"></i></button>
        <div style="margin-top:10px;font-size:12px;color:#818a91;">Add a new section or insert a template from the Embroidery library</div>
      </div>`;
      $('btn-open-presets').addEventListener('click', () => {
        state.showPresetPicker = true;
        renderAddSectionHost();
      });
      $('btn-open-templates').addEventListener('click', () => openModal('remote'));
    } else {
      const presets = (state.config?.presets || []).map(p =>
        `<button type="button" class="emb-preset-item" data-structure="${p.structure}" title="${p.cols.length} column(s)">
          ${p.cols.map(w => `<span class="emb-preset-col" style="flex:${w};"></span>`).join('')}
        </button>`
      ).join('');
      els.addSectionHost.innerHTML = `<div class="emb-add-section-box" style="position:relative;">
        <button type="button" id="btn-close-presets" style="position:absolute;top:10px;right:12px;background:none;border:0;color:#818a91;cursor:pointer;font-size:16px;"><i class="eicon-close"></i></button>
        <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#6d7882;">Select your Structure</div>
        <div class="emb-preset-grid">${presets}</div>
      </div>`;
      $('btn-close-presets').addEventListener('click', () => {
        state.showPresetPicker = false;
        renderAddSectionHost();
      });
      els.addSectionHost.querySelectorAll('.emb-preset-item').forEach(btn => {
        btn.addEventListener('click', () => addSection(Number(btn.dataset.structure)));
      });
    }
  }

  function bindCanvasEvents() {
    // Section actions
    els.canvasInner.querySelectorAll('.emb-canvas-section').forEach(secEl => {
      const secId = secEl.dataset.sectionId;
      secEl.addEventListener('click', (e) => {
        if (e.target === secEl || e.target.classList.contains('emb-section-container')) {
          state.selected = { type: 'section', id: secId };
          state.panelMode = 'inspector';
          state.inspectorTab = 'style';
          renderCanvas();
          renderPanel();
        }
      });
      secEl.querySelectorAll('.emb-section-handle button').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const act = btn.dataset.action;
          if (act === 'move-sec-up') moveSection(secId, -1);
          if (act === 'move-sec-down') moveSection(secId, 1);
          if (act === 'dup-sec') duplicateSection(secId);
          if (act === 'del-sec') deleteSection(secId);
          if (act === 'save-sec-block') saveSectionAsBlock(secId);
          if (act === 'edit-sec') {
            state.selected = { type: 'section', id: secId };
            state.panelMode = 'inspector';
            state.inspectorTab = 'layout';
            renderCanvas();
            renderPanel();
          }
        });
      });
    });

    // Drag-to-resize column widths
    els.canvasInner.querySelectorAll('.emb-col-resizer').forEach(handle => {
      handle.addEventListener('mousedown', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const secId = handle.dataset.resizeSec;
        const idx = Number(handle.dataset.resizeIdx);
        const sec = findSection(secId);
        if (!sec || !sec.elements || !sec.elements[idx] || !sec.elements[idx + 1]) return;
        const leftCol = sec.elements[idx];
        const rightCol = sec.elements[idx + 1];
        const container = handle.closest('.emb-section-container');
        if (!container) return;
        const totalWidthPx = container.getBoundingClientRect().width || 1;
        const startX = e.clientX;
        const startLeft = Number(leftCol.width) || 50;
        const startRight = Number(rightCol.width) || 50;
        const sumPct = startLeft + startRight;
        const leftEl = container.querySelector(`[data-column-id="${leftCol.id}"]`);
        const rightEl = container.querySelector(`[data-column-id="${rightCol.id}"]`);
        document.body.classList.add('emb-resizing-cols');
        pushHistory('Resized Columns');

        const onMove = (mv) => {
          const deltaPct = ((mv.clientX - startX) / totalWidthPx) * 100;
          const minPct = 15;
          const nextLeft = Math.max(minPct, Math.min(sumPct - minPct, Math.round((startLeft + deltaPct) * 10) / 10));
          const nextRight = Math.round((sumPct - nextLeft) * 10) / 10;
          leftCol.width = nextLeft;
          rightCol.width = nextRight;
          if (leftEl) { leftEl.style.flex = `0 0 ${nextLeft}%`; leftEl.style.maxWidth = `${nextLeft}%`; }
          if (rightEl) { rightEl.style.flex = `0 0 ${nextRight}%`; rightEl.style.maxWidth = `${nextRight}%`; }
        };
        const onUp = () => {
          document.body.classList.remove('emb-resizing-cols');
          window.removeEventListener('mousemove', onMove);
          window.removeEventListener('mouseup', onUp);
          showToast(`Columns: ${leftCol.width}% / ${rightCol.width}%`);
        };
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
      });
    });

    // Column selection & drop targets
    els.canvasInner.querySelectorAll('.emb-canvas-column').forEach(colEl => {
      const secId = colEl.dataset.sectionId;
      const colId = colEl.dataset.columnId;

      colEl.querySelector('.emb-col-badge')?.addEventListener('click', (e) => {
        e.stopPropagation();
        state.selected = { type: 'column', id: colId, sectionId: secId };
        state.panelMode = 'inspector';
        state.inspectorTab = 'style';
        renderCanvas();
        renderPanel();
      });

      colEl.querySelector('.emb-col-empty')?.addEventListener('click', (e) => {
        e.stopPropagation();
        state.selected = { type: 'column', id: colId, sectionId: secId };
        state.panelMode = 'elements';
        renderPanel();
      });

      colEl.addEventListener('dragover', (e) => {
        if (!state.dragPayload) return;
        e.preventDefault();
        colEl.classList.add('drag-over');
      });
      colEl.addEventListener('dragleave', () => colEl.classList.remove('drag-over'));
      colEl.addEventListener('drop', (e) => {
        e.preventDefault();
        e.stopPropagation();
        colEl.classList.remove('drag-over');
        if (!state.dragPayload) return;
        const p = state.dragPayload;
        state.dragPayload = null;
        if (p.kind === 'new-widget') {
          insertWidgetIntoColumn(p.widgetType, secId, colId);
        } else if (p.kind === 'move-widget') {
          moveWidgetBetween(p.sectionId, p.columnId, p.widgetId, secId, colId);
        }
      });
    });

    // Widget selection, actions, drag, inline edit
    els.canvasInner.querySelectorAll('.emb-canvas-widget').forEach(wEl => {
      const wId = wEl.dataset.widgetId;
      const secId = wEl.dataset.sectionId;
      const colId = wEl.dataset.columnId;

      wEl.addEventListener('click', (e) => {
        if (e.target.closest('button[data-tab-idx]') || e.target.closest('button[data-acc-idx]') || e.target.closest('button[data-toggle-idx]') || e.target.closest('button[data-carousel-step]') || e.target.closest('[data-ebs-prev], [data-ebs-next], [data-ebs-goto]')) {
          return;
        }
        e.stopPropagation();
        if (state.selected?.id !== wId || state.panelMode !== 'inspector') {
          state.selected = { type: 'widget', id: wId, sectionId: secId, columnId: colId };
          state.panelMode = 'inspector';
          state.inspectorTab = 'content';
          renderCanvas();
          renderPanel();
        }
      });

      wEl.addEventListener('dragstart', (e) => {
        if (e.target.isContentEditable || e.target.closest?.('[contenteditable="true"]')) {
          e.preventDefault();
          return;
        }
        e.stopPropagation();
        state.dragPayload = { kind: 'move-widget', widgetId: wId, sectionId: secId, columnId: colId };
        if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
      });

      wEl.querySelector('[data-action="open-banner-builder"]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        const w = findWidget(secId, colId, wId);
        if (!w || !window.EmbroideryBannerSliderBuilder) return;
        window.EmbroideryBannerSliderBuilder.open({
          settings: w.settings,
          onSave: (nextSettings) => {
            pushHistory('Updated Banner Slider');
            w.settings = nextSettings;
            state.selected = { type: 'widget', id: wId, sectionId: secId, columnId: colId };
            state.panelMode = 'inspector';
            renderCanvas();
            renderPanel();
            showToast('Banner Slider updated');
          }
        });
      });

      wEl.querySelectorAll('.emb-widget-actions button').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const act = btn.dataset.action;
          if (act === 'edit-widget') {
            state.selected = { type: 'widget', id: wId, sectionId: secId, columnId: colId };
            state.panelMode = 'inspector';
            state.inspectorTab = 'content';
            renderCanvas();
            renderPanel();
          } else if (act === 'copy-style') {
            const w = findWidget(secId, colId, wId);
            if (w) copyWidgetStyle(w);
          } else if (act === 'paste-style') {
            const w = findWidget(secId, colId, wId);
            if (w) pasteWidgetStyle(w);
          } else if (act === 'dup-widget') {
            duplicateWidget(secId, colId, wId);
          } else if (act === 'del-widget') {
            deleteWidget(secId, colId, wId);
          }
        });
      });

      // Inline editing sync (plain text for heading, sanitized rich HTML for text-editor)
      wEl.querySelectorAll('[data-inline-field]').forEach(ed => {
        const field = ed.dataset.inlineField;
        const isRich = field === 'text';

        ed.addEventListener('mousedown', () => { wEl.setAttribute('draggable', 'false'); });
        ed.addEventListener('focus', () => { wEl.setAttribute('draggable', 'false'); });

        if (isRich) {
          ed.addEventListener('mouseup', () => showInlineToolbarForSelection(ed, secId, colId, wId));
          ed.addEventListener('keyup', () => showInlineToolbarForSelection(ed, secId, colId, wId));
          ed.addEventListener('input', () => {
            const widget = findWidget(secId, colId, wId);
            if (!widget) return;
            const cleaned = sanitizeRichHtml(ed.innerHTML);
            widget.settings[field] = cleaned;
            const panelSurface = $('emb-wysiwyg-surface');
            if (panelSurface && state.selected?.id === wId && document.activeElement !== panelSurface) {
              panelSurface.innerHTML = cleaned;
            }
            const panelSrc = $('emb-wysiwyg-source');
            if (panelSrc && state.selected?.id === wId && document.activeElement !== panelSrc) {
              panelSrc.value = cleaned;
            }
          });
        }

        ed.addEventListener('blur', () => {
          wEl.setAttribute('draggable', 'true');
          setTimeout(() => {
            if (!inlineToolbarEl?.contains(document.activeElement)) hideInlineToolbar();
          }, 150);
          const widget = findWidget(secId, colId, wId);
          if (!widget) return;
          const value = isRich ? sanitizeRichHtml(ed.innerHTML) : ed.innerText;
          if (widget.settings[field] !== value) {
            pushHistory('Edited Text');
            widget.settings[field] = value;
            if (state.panelMode === 'inspector' && state.selected?.id === wId) {
              if (isRich) {
                const panelSurface = $('emb-wysiwyg-surface');
                if (panelSurface) panelSurface.innerHTML = value;
                const panelSrc = $('emb-wysiwyg-source');
                if (panelSrc) panelSrc.value = value;
              } else {
                renderPanel();
              }
            }
          }
        });
      });
    });

    // Interactive Tabs / Accordion / Toggle / Carousel
    els.canvasInner.querySelectorAll('button[data-tab-idx]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.widgetId;
        state.widgetUiState[id] = { ...(state.widgetUiState[id] || {}), tab: Number(btn.dataset.tabIdx) };
        renderCanvas();
      });
    });
    els.canvasInner.querySelectorAll('button[data-acc-idx]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.widgetId;
        const idx = Number(btn.dataset.accIdx);
        const cur = state.widgetUiState[id]?.acc ?? 0;
        state.widgetUiState[id] = { ...(state.widgetUiState[id] || {}), acc: cur === idx ? -1 : idx };
        renderCanvas();
      });
    });
    els.canvasInner.querySelectorAll('button[data-toggle-idx]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.widgetId;
        const idx = Number(btn.dataset.toggleIdx);
        const prev = state.widgetUiState[id]?.toggle || { 0: true };
        state.widgetUiState[id] = { ...(state.widgetUiState[id] || {}), toggle: { ...prev, [idx]: !prev[idx] } };
        renderCanvas();
      });
    });
    els.canvasInner.querySelectorAll('button[data-carousel-step]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.widgetId;
        const step = Number(btn.dataset.carouselStep);
        const cur = state.widgetUiState[id]?.slide || 0;
        state.widgetUiState[id] = { ...(state.widgetUiState[id] || {}), slide: (cur + step + 100) % 100 };
        renderCanvas();
      });
    });
  }

  // ---------- Left Panel Rendering ----------

  function setHeaderTitle(text, isLogo = false) {
    if (isLogo) {
      els.panelTitle.innerHTML = `<img src="/assets/images/logo-panel.svg" alt="Vibe" style="height: 20px; vertical-align: middle;" />`;
    } else {
      els.panelTitle.textContent = text;
    }
  }

  function renderPanel() {
    $('embroidery-panel-footer-settings')?.classList.toggle('active', state.panelMode === 'settings');
    $('embroidery-panel-footer-navigator')?.classList.toggle('active', state.panelMode === 'navigator');
    $('embroidery-panel-footer-history')?.classList.toggle('active', state.panelMode === 'history');
    switch (state.panelMode) {
      case 'menu': return renderMenuPanel();
      case 'inspector': return renderInspectorPanel();
      case 'settings': return renderPageSettingsPanel();
      case 'history': return renderHistoryPanel();
      case 'schemes-color': return renderSchemesColorPanel();
      case 'schemes-typo': return renderSchemesTypoPanel();
      case 'pages': return renderPagesPanel();
      case 'header-builder': return renderHeaderBuilderPanel();
      case 'footer-builder': return renderFooterBuilderPanel();
      case 'navigator': return renderNavigatorPanel();
      default: return renderElementsPanel();
    }
  }

  function renderNavigatorPanel() {
    setHeaderTitle('Navigator');
    const sections = state.currentPage?.elements || [];

    const treeHtml = sections.length ? sections.map((sec, sIdx) => {
      const secCollapsed = !!state.navCollapsed[sec.id];
      const secSelected = state.selected?.type === 'section' && state.selected?.id === sec.id;
      const secHidden = !!sec.settings?.hidden;
      const secLabel = (() => {
        for (const c of (sec.elements || [])) {
          const h = (c.elements || []).find(w => w.widgetType === 'heading' && w.settings?.title);
          if (h) return String(h.settings.title).trim().slice(0, 26);
        }
        return `Section ${sIdx + 1}`;
      })();

      const colsHtml = (sec.elements || []).map((col, cIdx) => {
        const colCollapsed = !!state.navCollapsed[col.id];
        const colSelected = state.selected?.type === 'column' && state.selected?.id === col.id;
        const widgetsHtml = (col.elements || []).map((w, wIdx) => {
          const def = getWidgetDef(w.widgetType);
          const wSelected = state.selected?.type === 'widget' && state.selected?.id === w.id;
          const wHidden = !!w.settings?.hidden;
          const wLabel = w.settings?.title
            ? `${def ? def.title : w.widgetType}: ${String(w.settings.title).trim().slice(0, 18)}`
            : (def ? def.title : w.widgetType);
          return `<div class="emb-nav-row emb-nav-widget-row ${wSelected ? 'selected' : ''} ${wHidden ? 'is-hidden-row' : ''}" data-nav-sel="widget" data-sec-id="${escapeHtml(sec.id)}" data-col-id="${escapeHtml(col.id)}" data-w-id="${escapeHtml(w.id)}">
            <i class="${escapeHtml(def?.icon || 'fa fa-cube')}" style="width:12px;text-align:center;opacity:0.75;" aria-hidden="true"></i>
            <span class="emb-nav-label" title="${escapeHtml(wLabel)}">${escapeHtml(wLabel)}</span>
            <button type="button" class="emb-nav-act" data-nav-act="toggle-vis" title="${wHidden ? 'Show' : 'Hide'}"><i class="fa ${wHidden ? 'fa-eye-slash' : 'fa-eye'}"></i></button>
            <button type="button" class="emb-nav-act" data-nav-act="up" ${wIdx === 0 ? 'disabled style="opacity:0.3;"' : ''} title="Move Up"><i class="fa fa-angle-up"></i></button>
            <button type="button" class="emb-nav-act" data-nav-act="down" ${wIdx === col.elements.length - 1 ? 'disabled style="opacity:0.3;"' : ''} title="Move Down"><i class="fa fa-angle-down"></i></button>
            <button type="button" class="emb-nav-act" data-nav-act="dup" title="Duplicate"><i class="fa fa-clone"></i></button>
            <button type="button" class="emb-nav-act" data-nav-act="del" title="Delete"><i class="fa fa-trash"></i></button>
            <button type="button" class="emb-nav-act" data-nav-act="edit" title="Edit in Inspector"><i class="fa fa-pencil"></i></button>
          </div>`;
        }).join('');

        return `<div class="emb-nav-col">
          <div class="emb-nav-row emb-nav-col-row ${colSelected ? 'selected' : ''}" data-nav-sel="column" data-sec-id="${escapeHtml(sec.id)}" data-col-id="${escapeHtml(col.id)}">
            <button type="button" class="emb-nav-act" data-nav-toggle="${escapeHtml(col.id)}" title="${colCollapsed ? 'Expand' : 'Collapse'}"><i class="fa ${colCollapsed ? 'fa-caret-right' : 'fa-caret-down'}"></i></button>
            <i class="fa fa-columns" style="opacity:0.7;" aria-hidden="true"></i>
            <span class="emb-nav-label">Column ${cIdx + 1} (${Math.round(Number(col.width) || 100)}%)</span>
            <button type="button" class="emb-nav-act" data-nav-act="edit" title="Edit Column"><i class="fa fa-pencil"></i></button>
          </div>
          ${colCollapsed ? '' : `<div class="emb-nav-children">${widgetsHtml || '<div style="padding:5px 16px;font-size:10px;color:#99a3ad;">Empty column</div>'}</div>`}
        </div>`;
      }).join('');

      return `<div class="emb-nav-node">
        <div class="emb-nav-row ${secSelected ? 'selected' : ''} ${secHidden ? 'is-hidden-row' : ''}" data-nav-sel="section" data-sec-id="${escapeHtml(sec.id)}">
          <button type="button" class="emb-nav-act" data-nav-toggle="${escapeHtml(sec.id)}" title="${secCollapsed ? 'Expand' : 'Collapse'}"><i class="fa ${secCollapsed ? 'fa-caret-right' : 'fa-caret-down'}"></i></button>
          <i class="fa fa-th-large" style="color:#B7084E;opacity:0.85;" aria-hidden="true"></i>
          <span class="emb-nav-label" title="${escapeHtml(secLabel)}">${escapeHtml(secLabel)}</span>
          <button type="button" class="emb-nav-act" data-nav-act="toggle-vis" title="${secHidden ? 'Show' : 'Hide'}"><i class="fa ${secHidden ? 'fa-eye-slash' : 'fa-eye'}"></i></button>
          <button type="button" class="emb-nav-act" data-nav-act="up" ${sIdx === 0 ? 'disabled style="opacity:0.3;"' : ''} title="Move Up"><i class="fa fa-angle-up"></i></button>
          <button type="button" class="emb-nav-act" data-nav-act="down" ${sIdx === sections.length - 1 ? 'disabled style="opacity:0.3;"' : ''} title="Move Down"><i class="fa fa-angle-down"></i></button>
          <button type="button" class="emb-nav-act" data-nav-act="dup" title="Duplicate"><i class="fa fa-clone"></i></button>
          <button type="button" class="emb-nav-act" data-nav-act="del" title="Delete"><i class="fa fa-trash"></i></button>
          <button type="button" class="emb-nav-act" data-nav-act="edit" title="Edit Section"><i class="fa fa-pencil"></i></button>
        </div>
        ${secCollapsed ? '' : `<div class="emb-nav-children">${colsHtml}</div>`}
      </div>`;
    }).join('') : `<div style="padding:20px 14px;text-align:center;color:#818a91;font-size:12px;">No sections on this page yet.</div>`;

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab" data-panel-switch="elements">Elements</div>
        <div class="emb-panel-nav-tab active" data-panel-switch="navigator">Navigator</div>
      </div>
      <div class="emb-controls-section" style="margin-top:0;display:flex;align-items:center;justify-content:space-between;gap:6px;">
        <span style="font-size:11px;color:#6d7882;">${sections.length} section${sections.length === 1 ? '' : 's'}</span>
        <div style="display:flex;gap:4px;">
          <button type="button" id="emb-nav-add-sec" class="emb-btn-sm accent"><i class="fa fa-plus"></i> Section</button>
          <button type="button" id="emb-nav-expand-all" class="emb-btn-sm" title="Expand All"><i class="fa fa-expand"></i></button>
          <button type="button" id="emb-nav-collapse-all" class="emb-btn-sm" title="Collapse All"><i class="fa fa-compress"></i></button>
        </div>
      </div>
      <div class="emb-nav-tree">${treeHtml}</div>
    `;

    els.panelContent.querySelectorAll('[data-panel-switch]').forEach((tab) => {
      tab.addEventListener('click', () => {
        state.panelMode = tab.dataset.panelSwitch;
        renderPanel();
      });
    });

    $('emb-nav-add-sec')?.addEventListener('click', () => addSection(10));
    $('emb-nav-expand-all')?.addEventListener('click', () => {
      state.navCollapsed = {};
      renderNavigatorPanel();
    });
    $('emb-nav-collapse-all')?.addEventListener('click', () => {
      state.navCollapsed = {};
      sections.forEach((sec) => {
        state.navCollapsed[sec.id] = true;
      });
      renderNavigatorPanel();
    });

    els.panelContent.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.navToggle;
        state.navCollapsed[id] = !state.navCollapsed[id];
        renderNavigatorPanel();
      });
    });

    els.panelContent.querySelectorAll('[data-nav-sel]').forEach((row) => {
      const kind = row.dataset.navSel;
      const secId = row.dataset.secId;
      const colId = row.dataset.colId;
      const wId = row.dataset.wId;

      const selectTarget = () => {
        if (kind === 'section') {
          state.selected = { type: 'section', id: secId };
        } else if (kind === 'column') {
          state.selected = { type: 'column', id: colId, sectionId: secId };
        } else if (kind === 'widget') {
          state.selected = { type: 'widget', id: wId, sectionId: secId, columnId: colId };
        }
      };

      row.addEventListener('click', () => {
        selectTarget();
        renderCanvas();
        renderNavigatorPanel();
        const canvasEl = kind === 'section'
          ? document.querySelector(`[data-section-id="${CSS.escape(secId)}"]`)
          : kind === 'column'
            ? document.querySelector(`[data-column-id="${CSS.escape(colId)}"]`)
            : document.querySelector(`[data-widget-id="${CSS.escape(wId)}"]`);
        canvasEl?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });

      row.querySelectorAll('[data-nav-act]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const act = btn.dataset.navAct;
          if (act === 'edit') {
            selectTarget();
            state.panelMode = 'inspector';
            state.inspectorTab = kind === 'section' ? 'style' : 'content';
            renderCanvas();
            renderPanel();
            return;
          }
          if (kind === 'section') {
            const sec = findSection(secId);
            if (!sec) return;
            if (act === 'toggle-vis') {
              pushHistory(sec.settings?.hidden ? 'Shown Section' : 'Hidden Section');
              if (!sec.settings) sec.settings = {};
              sec.settings.hidden = !sec.settings.hidden;
              renderCanvas();
              renderNavigatorPanel();
            } else if (act === 'up') {
              moveSection(secId, -1);
              renderNavigatorPanel();
            } else if (act === 'down') {
              moveSection(secId, 1);
              renderNavigatorPanel();
            } else if (act === 'dup') {
              duplicateSection(secId);
              renderNavigatorPanel();
            } else if (act === 'del') {
              deleteSection(secId);
              if (state.panelMode === 'elements') state.panelMode = 'navigator';
              renderPanel();
            }
          } else if (kind === 'widget') {
            const w = findWidget(secId, colId, wId);
            if (!w) return;
            if (act === 'toggle-vis') {
              pushHistory(w.settings?.hidden ? 'Shown Widget' : 'Hidden Widget');
              if (!w.settings) w.settings = {};
              w.settings.hidden = !w.settings.hidden;
              renderCanvas();
              renderNavigatorPanel();
            } else if (act === 'up') {
              moveWidgetInColumn(secId, colId, wId, -1);
            } else if (act === 'down') {
              moveWidgetInColumn(secId, colId, wId, 1);
            } else if (act === 'dup') {
              duplicateWidget(secId, colId, wId);
              renderNavigatorPanel();
            } else if (act === 'del') {
              deleteWidget(secId, colId, wId);
              if (state.panelMode === 'elements') state.panelMode = 'navigator';
              renderPanel();
            }
          }
        });
      });
    });
  }

  function renderElementsPanel() {
    setHeaderTitle('', true);
    const q = state.searchQuery.trim().toLowerCase();
    const categories = state.config?.categories || [];
    const widgets = state.config?.widgets || [];

    const blocks = categories.map(cat => {
      const items = widgets.filter(w => w.category === cat.name && (!q || w.title.toLowerCase().includes(q) || w.type.toLowerCase().includes(q)));
      if (!items.length) return '';
      return `<div class="emb-category-block">
        <div class="emb-category-title"><span>${escapeHtml(cat.title)}</span><i class="fa fa-caret-down"></i></div>
        <div class="emb-elements-grid">
          ${items.map(w => `<div class="emb-widget-tile" draggable="true" data-widget-type="${escapeHtml(w.type)}" title="Drag or click to add ${escapeHtml(w.title)}">
            <i class="${escapeHtml(w.icon)}" aria-hidden="true"></i>
            <span>${escapeHtml(w.title)}</span>
          </div>`).join('')}
        </div>
      </div>`;
    }).join('');

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab active" data-panel-switch="elements">Elements</div>
        <div class="emb-panel-nav-tab" data-panel-switch="navigator">Navigator</div>
      </div>
      <div class="emb-search-box">
        <input type="search" id="emb-widget-search" placeholder="Search Widget..." value="${escapeHtml(state.searchQuery)}" />
        <i class="fa fa-search" aria-hidden="true"></i>
      </div>
      <div id="emb-elements-list">${blocks || '<div style="padding:18px;text-align:center;color:#818a91;font-size:12px;">No matching widgets</div>'}</div>
    `;

    els.panelContent.querySelectorAll('[data-panel-switch]').forEach((tab) => {
      tab.addEventListener('click', () => {
        state.panelMode = tab.dataset.panelSwitch;
        renderPanel();
      });
    });

    const searchInput = $('emb-widget-search');
    searchInput.addEventListener('input', () => {
      state.searchQuery = searchInput.value;
      renderElementsPanel();
      const restored = $('emb-widget-search');
      if (restored) {
        restored.focus();
        restored.setSelectionRange(restored.value.length, restored.value.length);
      }
    });

    els.panelContent.querySelectorAll('.emb-widget-tile').forEach(tile => {
      const type = tile.dataset.widgetType;
      tile.addEventListener('click', () => quickAddWidget(type));
      tile.addEventListener('dragstart', (e) => {
        state.dragPayload = { kind: 'new-widget', widgetType: type };
        if (e.dataTransfer) e.dataTransfer.effectAllowed = 'copy';
      });
    });
  }

  function renderMenuPanel() {
    setHeaderTitle('Menu');
    els.panelContent.innerHTML = `
      <div class="emb-menu-group-title">Site &amp; Style</div>
      <div class="emb-menu-item" data-nav="header-builder"><i class="fa fa-window-maximize"></i><span>Header Builder</span></div>
      <div class="emb-menu-item" data-nav="menu-builder"><i class="fa fa-bars"></i><span>Menu Builder (Mega / Flyout)</span></div>
      <div class="emb-menu-item" data-nav="footer-builder"><i class="fa fa-columns"></i><span>Footer Builder</span></div>
      <div class="emb-menu-item" data-nav="schemes-color"><i class="fa fa-paint-brush"></i><span>Default Colors</span></div>
      <div class="emb-menu-item" data-nav="schemes-typo"><i class="fa fa-font"></i><span>Default Fonts</span></div>
      <div class="emb-menu-item" data-nav="settings"><i class="fa fa-cog"></i><span>Page Settings</span></div>
      <div class="emb-menu-group-title">Workspace</div>
      <div class="emb-menu-item" data-nav="navigator"><i class="fa fa-sitemap"></i><span>Layers Navigator</span></div>
      <div class="emb-menu-item" data-nav="media-lib"><i class="fa fa-picture-o"></i><span>Media Library</span></div>
      <div class="emb-menu-item" data-nav="pages"><i class="fa fa-files-o"></i><span>Manage Pages (${state.pages.length})</span></div>
      <div class="emb-menu-item" data-nav="library"><i class="eicon-folder"></i><span>Template Library</span></div>
      <div class="emb-menu-item" data-nav="preview"><i class="fa fa-eye"></i><span>Open Live Preview</span></div>
      <div class="emb-menu-item" data-nav="export"><i class="fa fa-download"></i><span>Export Clean HTML</span></div>
      <div class="emb-menu-group-title">More</div>
      <div class="emb-menu-item" data-nav="elements"><i class="eicon-apps"></i><span>Back to Widgets</span></div>
    `;
    els.panelContent.querySelectorAll('.emb-menu-item').forEach(item => {
      item.addEventListener('click', () => {
        const nav = item.dataset.nav;
        if (nav === 'library') return openModal('remote');
        if (nav === 'media-lib') {
          return window.EmbroideryMedia?.open({ title: 'Media Library' });
        }
        if (nav === 'menu-builder') {
          return openHeaderMenuBuilder();
        }
        if (nav === 'preview') return openPreviewModal();
        if (nav === 'export') return triggerExportHtml();
        state.panelMode = nav;
        renderPanel();
      });
    });
  }

  function renderPagesPanel() {
    setHeaderTitle('Pages');
    const rows = state.pages.map(p => `
      <div class="emb-history-item ${p.id === state.currentPage?.id ? 'active' : ''}" data-open-page="${escapeHtml(p.id)}">
        <div>
          <div>${escapeHtml(p.title)}</div>
          <div class="emb-history-meta">${escapeHtml(p.status)} &middot; ${p.sectionCount} section(s)</div>
        </div>
        ${p.id !== 'home' ? `<button type="button" class="emb-btn-sm danger" data-del-page="${escapeHtml(p.id)}" title="Delete"><i class="fa fa-trash"></i></button>` : ''}
      </div>
    `).join('');

    els.panelContent.innerHTML = `
      <div class="emb-controls-section" style="margin-top:0;">
        <div class="emb-controls-heading"><span>Create New Page</span></div>
        <div class="emb-control-field">
          <input type="text" id="new-page-title" class="emb-control-input" placeholder="e.g. Pricing Page" />
        </div>
        <button type="button" id="btn-create-page" class="emb-btn-sm success"><i class="fa fa-plus"></i> Create Page</button>
      </div>
      <div class="emb-menu-group-title">All Pages</div>
      ${rows}
    `;

    $('btn-create-page').addEventListener('click', async () => {
      const title = $('new-page-title').value.trim() || 'Untitled Page';
      const created = await api('/api/pages', { method: 'POST', body: JSON.stringify({ title }) });
      await loadPagesList();
      await openPage(created.id);
      showToast(`Created "${created.title}"`);
    });

    els.panelContent.querySelectorAll('[data-open-page]').forEach(row => {
      row.addEventListener('click', async (e) => {
        if (e.target.closest('[data-del-page]')) return;
        await openPage(row.dataset.openPage);
      });
    });

    els.panelContent.querySelectorAll('[data-del-page]').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        const id = btn.dataset.delPage;
        await api(`/api/pages/${encodeURIComponent(id)}`, { method: 'DELETE' });
        await loadPagesList();
        if (state.currentPage?.id === id) {
          await openPage('home');
        } else {
          renderPagesPanel();
        }
        showToast('Page deleted');
      });
    });
  }

  function renderPageSettingsPanel() {
    setHeaderTitle('Page Settings');
    const p = state.currentPage;
    els.panelContent.innerHTML = `
      <div class="emb-controls-section" style="margin-top:0;">
        <div class="emb-controls-heading"><span>Document Settings</span></div>
        <div class="emb-control-field">
          <label class="emb-control-label">Page Title</label>
          <input type="text" id="ps-title" class="emb-control-input" value="${escapeHtml(p.title)}" />
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label">Page Status</label>
          <select id="ps-status" class="emb-control-select">
            <option value="publish" ${p.status === 'publish' ? 'selected' : ''}>Published</option>
            <option value="draft" ${p.status === 'draft' ? 'selected' : ''}>Draft</option>
          </select>
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label">Canvas Background</label>
          <div class="emb-color-row">
            <input type="color" id="ps-bg" value="${escapeHtml(p.settings?.page_background || '#ffffff')}" />
            <input type="text" id="ps-bg-hex" class="emb-control-input" value="${escapeHtml(p.settings?.page_background || '#ffffff')}" />
          </div>
        </div>
      </div>
      <div class="emb-controls-section">
        <div class="emb-controls-heading"><span>Header &amp; Footer Visibility</span></div>
        <div class="emb-ps-chrome-box">
          <label><input type="checkbox" id="ps-show-header" ${p.settings?.show_header !== false ? 'checked' : ''} /> Show Site Header</label>
          <button type="button" class="emb-btn-sm" id="ps-edit-header"><i class="fa fa-pencil"></i> Edit</button>
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label">Header Preset Override (This Page)</label>
          <select id="ps-header-preset" class="emb-control-select">
            <option value="">Use Global Header</option>
            <option value="classic" ${p.settings?.header_override?.layout === 'classic' && !p.settings?.header_override?.transparent_overlay ? 'selected' : ''}>Classic</option>
            <option value="centered" ${p.settings?.header_override?.layout === 'centered' ? 'selected' : ''}>Centered</option>
            <option value="minimal" ${p.settings?.header_override?.layout === 'minimal' ? 'selected' : ''}>Minimal</option>
            <option value="split" ${p.settings?.header_override?.layout === 'split' ? 'selected' : ''}>Split</option>
            <option value="transparent" ${p.settings?.header_override?.transparent_overlay ? 'selected' : ''}>Transparent Overlay</option>
          </select>
        </div>
        <div class="emb-ps-chrome-box">
          <label><input type="checkbox" id="ps-show-footer" ${p.settings?.show_footer !== false ? 'checked' : ''} /> Show Site Footer</label>
          <button type="button" class="emb-btn-sm" id="ps-edit-footer"><i class="fa fa-pencil"></i> Edit</button>
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label">Footer Preset Override (This Page)</label>
          <select id="ps-footer-preset" class="emb-control-select">
            <option value="">Use Global Footer</option>
            <option value="columns-4" ${p.settings?.footer_override?.layout === 'columns-4' ? 'selected' : ''}>4 Columns</option>
            <option value="columns-3" ${p.settings?.footer_override?.layout === 'columns-3' ? 'selected' : ''}>3 Columns</option>
            <option value="centered" ${p.settings?.footer_override?.layout === 'centered' ? 'selected' : ''}>Centered</option>
            <option value="minimal" ${p.settings?.footer_override?.layout === 'minimal' ? 'selected' : ''}>Compact Minimal</option>
          </select>
        </div>
      </div>
    `;
    $('ps-title').addEventListener('input', (e) => { p.title = e.target.value; });
    $('ps-status').addEventListener('change', (e) => { p.status = e.target.value; });
    $('ps-bg').addEventListener('input', (e) => {
      p.settings.page_background = e.target.value;
      $('ps-bg-hex').value = e.target.value;
      renderCanvas();
    });
    $('ps-bg-hex').addEventListener('input', (e) => {
      p.settings.page_background = e.target.value;
      renderCanvas();
    });
    $('ps-show-header').addEventListener('change', (e) => {
      p.settings.show_header = e.target.checked;
      renderSiteChromeInCanvas();
    });
    $('ps-header-preset').addEventListener('change', (e) => {
      const v = e.target.value;
      if (!v) delete p.settings.header_override;
      else if (v === 'transparent') p.settings.header_override = { transparent_overlay: true, sticky: true, text_color: '#ffffff', scrolled_bg: '#ffffff', scrolled_text_color: '#2d343a' };
      else p.settings.header_override = { layout: v, transparent_overlay: false };
      renderSiteChromeInCanvas();
    });
    $('ps-show-footer').addEventListener('change', (e) => {
      p.settings.show_footer = e.target.checked;
      renderSiteChromeInCanvas();
    });
    $('ps-footer-preset').addEventListener('change', (e) => {
      const v = e.target.value;
      if (!v) delete p.settings.footer_override;
      else p.settings.footer_override = { layout: v };
      renderSiteChromeInCanvas();
    });
    $('ps-edit-header').addEventListener('click', () => {
      state.panelMode = 'header-builder';
      renderPanel();
      renderSiteChromeInCanvas();
    });
    $('ps-edit-footer').addEventListener('click', () => {
      state.panelMode = 'footer-builder';
      renderPanel();
      renderSiteChromeInCanvas();
    });
  }

  function colorFieldHtml(id, label, value) {
    const val = value || '#ffffff';
    return `<div class="emb-control-field">
      <label class="emb-control-label">${escapeHtml(label)}</label>
      <div class="emb-color-row">
        <input type="color" id="${id}" value="${escapeHtml(/^#[0-9a-fA-F]{6}$/.test(val) ? val : '#495157')}" />
        <input type="text" id="${id}-hex" class="emb-control-input" value="${escapeHtml(val)}" />
      </div>
    </div>`;
  }

  function bindColorField(id, onChange) {
    const picker = $(id);
    const hex = $(`${id}-hex`);
    if (picker) {
      picker.addEventListener('input', (e) => {
        if (hex) hex.value = e.target.value;
        onChange(e.target.value);
      });
    }
    if (hex) {
      hex.addEventListener('input', (e) => {
        const v = e.target.value.trim();
        if (picker && /^#[0-9a-fA-F]{6}$/.test(v)) picker.value = v;
        onChange(v);
      });
    }
  }

  function headerWireframeHtml(id) {
    if (id === 'centered') {
      return `<div class="emb-chrome-wireframe wf-centered">
        <span class="emb-wf-bar dark" style="width:28%;"></span>
        <span class="emb-wf-bar" style="width:65%;height:3px;"></span>
      </div>`;
    }
    if (id === 'minimal') {
      return `<div class="emb-chrome-wireframe">
        <div style="display:flex;align-items:center;gap:4px;flex:1;">
          <span class="emb-wf-bar dark" style="width:24%;"></span>
          <span class="emb-wf-bar" style="width:42%;height:3px;"></span>
        </div>
        <span class="emb-wf-bar accent" style="width:18%;"></span>
      </div>`;
    }
    if (id === 'split') {
      return `<div class="emb-chrome-wireframe">
        <span class="emb-wf-bar" style="width:28%;height:3px;"></span>
        <span class="emb-wf-bar dark" style="width:22%;"></span>
        <span class="emb-wf-bar accent" style="width:18%;"></span>
      </div>`;
    }
    return `<div class="emb-chrome-wireframe">
      <span class="emb-wf-bar dark" style="width:22%;"></span>
      <span class="emb-wf-bar" style="width:40%;height:3px;"></span>
      <span class="emb-wf-bar accent" style="width:18%;"></span>
    </div>`;
  }

  function footerWireframeHtml(id) {
    if (id === 'centered') {
      return `<div class="emb-chrome-wireframe wf-centered">
        <span class="emb-wf-bar dark" style="width:26%;"></span>
        <span class="emb-wf-bar" style="width:58%;height:3px;"></span>
        <span class="emb-wf-bar accent" style="width:30%;height:3px;"></span>
      </div>`;
    }
    if (id === 'minimal') {
      return `<div class="emb-chrome-wireframe">
        <span class="emb-wf-bar dark" style="width:22%;"></span>
        <span class="emb-wf-bar" style="width:36%;height:3px;"></span>
        <span class="emb-wf-bar" style="width:20%;height:3px;"></span>
      </div>`;
    }
    if (id === 'columns-3') {
      return `<div class="emb-chrome-wireframe wf-footer-grid-3">
        <span class="emb-wf-col dark"></span>
        <span class="emb-wf-col"></span>
        <span class="emb-wf-col"></span>
      </div>`;
    }
    return `<div class="emb-chrome-wireframe wf-footer-grid">
      <span class="emb-wf-col dark"></span>
      <span class="emb-wf-col"></span>
      <span class="emb-wf-col"></span>
      <span class="emb-wf-col"></span>
    </div>`;
  }

  async function saveSiteChrome(label) {
    const chrome = ensureSiteChrome();
    const updated = await api('/api/site-chrome', {
      method: 'PUT',
      body: JSON.stringify(chrome)
    });
    state.siteChrome = updated;
    renderSiteChromeInCanvas();
    showToast(label || 'Header & Footer saved');
  }

  function openHeaderMenuBuilder() {
    const chrome = ensureSiteChrome();
    if (!window.EmbroideryMenuBuilder) {
      showToast('Menu Builder failed to load');
      return;
    }
    window.EmbroideryMenuBuilder.open({
      header: chrome.header,
      pages: state.pages || [],
      onPickIcon: ({ value, title, onSelect }) => openIconPicker({ value, title, onSelect }),
      onPickMedia: ({ value, title, onSelect }) => window.EmbroideryMedia?.open({ value, title, onSelect }),
      onApply: async ({ menu_items, menu_settings }) => {
        chrome.header.menu_items = menu_items;
        chrome.header.menu_settings = menu_settings;
        await saveSiteChrome('Header menu saved');
        if (state.panelMode === 'header-builder') renderHeaderBuilderPanel();
      }
    });
  }

  function renderHeaderBuilderPanel() {
    setHeaderTitle('Header Builder');
    const chrome = ensureSiteChrome();
    const h = chrome.header;
    if (!Array.isArray(h.menu_items)) h.menu_items = [];
    const tab = state.headerBuilderTab || 'layout';
    const layouts = window.EmbroiderySiteChrome?.HEADER_LAYOUTS || [
      { id: 'classic', label: 'Classic', desc: 'Logo left, nav & CTA right' },
      { id: 'centered', label: 'Centered', desc: 'Stacked logo & centered nav' },
      { id: 'minimal', label: 'Minimal', desc: 'Logo & nav left, CTA right' },
      { id: 'split', label: 'Split', desc: 'Nav left, logo center, CTA right' }
    ];

    let bodyHtml = '';
    if (tab === 'layout') {
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <label class="emb-chrome-toggle-row">
            <span><strong>Enable Site Header</strong></span>
            <input type="checkbox" id="hb-enabled" ${h.enabled !== false ? 'checked' : ''} />
          </label>
          <div class="emb-controls-heading" style="margin-top:8px;"><span>Header Layout</span></div>
          <div class="emb-chrome-layout-grid">
            ${layouts.map(l => `<button type="button" class="emb-chrome-layout-card ${h.layout === l.id ? 'active' : ''}" data-hb-layout="${l.id}">
              ${headerWireframeHtml(l.id)}
              <div class="emb-chrome-layout-name">${escapeHtml(l.label)}</div>
              <div class="emb-chrome-layout-desc">${escapeHtml(l.desc)}</div>
            </button>`).join('')}
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Brand Name</label>
            <input type="text" id="hb-brand" class="emb-control-input" value="${escapeHtml(h.brand_name || '')}" />
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Logo URL</label>
            <div class="emb-media-inline-row">
              <input type="text" id="hb-logo" class="emb-control-input" value="${escapeHtml(h.logo_url || '')}" placeholder="/assets/images/vibe-logo-mark.svg" />
              <button type="button" class="emb-media-inline-btn" id="hb-logo-media" title="Choose Logo"><i class="fa fa-picture-o"></i> Media</button>
            </div>
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Logo Link</label>
            <input type="text" id="hb-brand-link" class="emb-control-input" value="${escapeHtml(h.brand_link || '/')}" />
          </div>
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Dimensions &amp; Behavior</span></div>
          <div class="emb-control-field">
            <label class="emb-control-label">Container Width</label>
            <select id="hb-width" class="emb-control-select">
              <option value="boxed" ${h.width_mode !== 'full' ? 'selected' : ''}>Boxed (1180px)</option>
              <option value="full" ${h.width_mode === 'full' ? 'selected' : ''}>Full Width</option>
            </select>
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label"><span>Header Height</span><span id="hb-height-val">${Number(h.height) || 70}px</span></label>
            <input type="range" id="hb-height" min="48" max="140" value="${Number(h.height) || 70}" style="width:100%;" />
          </div>
          <label class="emb-chrome-toggle-row"><span>Sticky Header</span><input type="checkbox" id="hb-sticky" ${h.sticky ? 'checked' : ''} /></label>
          <label class="emb-chrome-toggle-row"><span>Transparent Overlay Mode</span><input type="checkbox" id="hb-transparent" ${h.transparent_overlay ? 'checked' : ''} /></label>
          <label class="emb-chrome-toggle-row"><span>Bottom Border</span><input type="checkbox" id="hb-border" ${h.has_border !== false ? 'checked' : ''} /></label>
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Announcement Bar</span></div>
          <label class="emb-chrome-toggle-row"><span>Show Top Bar</span><input type="checkbox" id="hb-topbar-en" ${h.top_bar_enabled ? 'checked' : ''} /></label>
          <div class="emb-control-field">
            <input type="text" id="hb-topbar-text" class="emb-control-input" value="${escapeHtml(h.top_bar_text || '')}" placeholder="Announcement message..." />
          </div>
        </div>`;
    } else if (tab === 'menu') {
      const pageOpts = (state.pages || []).map(pg => `<option value="/preview/${escapeHtml(pg.id)}">${escapeHtml(pg.title)}</option>`).join('');
      const ms = h.menu_settings || {};
      const typeLabelMap = { link: 'Link', dropdown: 'Dropdown', flyout: 'Flyout', half_mega: 'Half Mega', mega: 'Mega', columns: 'Columns' };
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <button type="button" id="hb-open-menu-builder" class="emb-btn-sm accent" style="width:100%;justify-content:center;padding:9px 12px;font-size:12px;">
            <i class="fa fa-sitemap"></i> Open Visual Menu Builder
          </button>
          <div style="margin-top:7px;font-size:11px;color:#6d7882;line-height:1.45;">
            Build Mega, Half Mega, 3-level Flyout, Dropdown &amp; Fullscreen menus with live width transitions.
            <div style="margin-top:4px;color:#495157;">
              Active: ${escapeHtml(ms.mobile_mode || 'slide-right')} · ${escapeHtml(ms.panel_animation || 'fade-up')} · ${Number(ms.breakpoint) || 960}px
            </div>
          </div>
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Navigation Links (${h.menu_items.length})</span></div>
          ${h.menu_items.map((it, idx) => {
            const kids = Array.isArray(it.children) ? it.children : [];
            const mt = it.menu_type || (kids.length ? 'dropdown' : 'link');
            return `<div class="emb-hb-item-card">
              <div style="display:flex;justify-content:space-between;font-size:10px;color:#6d7882;margin-bottom:4px;">
                <span>${escapeHtml(typeLabelMap[mt] || mt)}</span>
                ${(mt === 'mega' || mt === 'half_mega' || mt === 'columns') ? `<span>${(it.columns || []).length} col</span>` : ''}
              </div>
              <div class="emb-chrome-link-row" style="margin-bottom:0;">
                <input type="text" class="emb-control-input" data-hb-item-label="${idx}" value="${escapeHtml(it.label || '')}" placeholder="Label" />
                <input type="text" class="emb-control-input" data-hb-item-url="${idx}" value="${escapeHtml(it.url || '#')}" placeholder="#section or URL" />
                <button type="button" class="emb-chrome-icon-btn" data-hb-item-del="${idx}" title="Remove"><i class="fa fa-trash"></i></button>
              </div>
              <div style="display:flex;gap:4px;margin-top:4px;align-items:center;">
                <select class="emb-hb-page-pick" data-hb-item-page="${idx}" style="margin-top:0;flex:1;">
                  <option value="">Link to page...</option>${pageOpts}
                </select>
                <button type="button" class="emb-btn-sm" data-hb-sub-add="${idx}" style="font-size:10px;padding:3px 6px;" title="Add Dropdown Submenu Item">+ Sub</button>
              </div>
              ${kids.length ? `<div class="emb-hb-sub-list">${kids.map((ch, ci) => `<div class="emb-chrome-link-row">
                <input type="text" class="emb-control-input" data-hb-sub-label="${idx}:${ci}" value="${escapeHtml(ch.label || '')}" placeholder="Sub-label" />
                <input type="text" class="emb-control-input" data-hb-sub-url="${idx}:${ci}" value="${escapeHtml(ch.url || '#')}" placeholder="URL" />
                <button type="button" class="emb-chrome-icon-btn" data-hb-sub-del="${idx}:${ci}" title="Remove"><i class="fa fa-times"></i></button>
              </div>`).join('')}</div>` : ''}
            </div>`;
          }).join('')}
          <button type="button" id="hb-add-item" class="emb-btn-sm accent" style="width:100%;justify-content:center;margin-top:4px;"><i class="fa fa-plus"></i> Add Menu Link</button>
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Action Button (CTA)</span></div>
          <label class="emb-chrome-toggle-row"><span>Show CTA Button</span><input type="checkbox" id="hb-cta-en" ${h.show_cta !== false ? 'checked' : ''} /></label>
          <div class="emb-control-field">
            <label class="emb-control-label">Button Text</label>
            <input type="text" id="hb-cta-text" class="emb-control-input" value="${escapeHtml(h.cta_text || '')}" />
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Button Link</label>
            <input type="text" id="hb-cta-link" class="emb-control-input" value="${escapeHtml(h.cta_link || '#')}" />
          </div>
        </div>`;
    } else {
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <div class="emb-controls-heading"><span>Header Colors</span></div>
          ${colorFieldHtml('hb-bg', 'Background Color', h.bg_color)}
          ${colorFieldHtml('hb-text', 'Text & Link Color', h.text_color)}
          ${colorFieldHtml('hb-accent', 'Accent / CTA Color', h.accent_color)}
          ${colorFieldHtml('hb-border-col', 'Border Color', h.border_color)}
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Sticky Scrolled State</span></div>
          ${colorFieldHtml('hb-scroll-bg', 'Scrolled Background', h.scrolled_bg || '#ffffff')}
          ${colorFieldHtml('hb-scroll-text', 'Scrolled Text Color', h.scrolled_text_color || '#2d343a')}
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Announcement Bar Colors</span></div>
          ${colorFieldHtml('hb-tb-bg', 'Top Bar Background', h.top_bar_bg)}
          ${colorFieldHtml('hb-tb-col', 'Top Bar Text', h.top_bar_color)}
        </div>`;
    }

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab ${tab === 'layout' ? 'active' : ''}" data-hb-tab="layout">Layout</div>
        <div class="emb-panel-nav-tab ${tab === 'menu' ? 'active' : ''}" data-hb-tab="menu">Menu</div>
        <div class="emb-panel-nav-tab ${tab === 'style' ? 'active' : ''}" data-hb-tab="style">Style</div>
      </div>
      <div style="padding:12px 15px 15px;">
        ${bodyHtml}
        <div class="emb-chrome-sticky-bar">
          <button type="button" class="emb-btn-sm" id="hb-back"><i class="fa fa-arrow-left"></i> Menu</button>
          <button type="button" class="emb-btn-sm success" id="hb-save"><i class="fa fa-check"></i> Save Header</button>
        </div>
      </div>`;

    els.panelContent.querySelectorAll('[data-hb-tab]').forEach(el => {
      el.addEventListener('click', () => {
        state.headerBuilderTab = el.dataset.hbTab;
        renderHeaderBuilderPanel();
      });
    });

    $('hb-back')?.addEventListener('click', () => {
      state.panelMode = 'menu';
      renderPanel();
      renderSiteChromeInCanvas();
    });
    $('hb-save')?.addEventListener('click', () => saveSiteChrome('Header saved globally'));

    if (tab === 'layout') {
      $('hb-enabled').addEventListener('change', (e) => { h.enabled = e.target.checked; renderSiteChromeInCanvas(); });
      els.panelContent.querySelectorAll('[data-hb-layout]').forEach(btn => {
        btn.addEventListener('click', () => {
          h.layout = btn.dataset.hbLayout;
          renderHeaderBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      $('hb-brand').addEventListener('input', (e) => { h.brand_name = e.target.value; renderSiteChromeInCanvas(); });
      $('hb-logo').addEventListener('input', (e) => { h.logo_url = e.target.value; renderSiteChromeInCanvas(); });
      $('hb-logo-media')?.addEventListener('click', () => {
        window.EmbroideryMedia?.open({
          value: h.logo_url || '',
          title: 'Choose Header Logo',
          onSelect: (item) => { h.logo_url = item.url; renderHeaderBuilderPanel(); renderSiteChromeInCanvas(); }
        });
      });
      $('hb-brand-link').addEventListener('input', (e) => { h.brand_link = e.target.value; renderSiteChromeInCanvas(); });
      $('hb-width').addEventListener('change', (e) => { h.width_mode = e.target.value; renderSiteChromeInCanvas(); });
      $('hb-height').addEventListener('input', (e) => {
        h.height = Number(e.target.value);
        $('hb-height-val').textContent = `${h.height}px`;
        renderSiteChromeInCanvas();
      });
      $('hb-sticky').addEventListener('change', (e) => { h.sticky = e.target.checked; renderSiteChromeInCanvas(); });
      $('hb-transparent').addEventListener('change', (e) => { h.transparent_overlay = e.target.checked; renderSiteChromeInCanvas(); });
      $('hb-border').addEventListener('change', (e) => { h.has_border = e.target.checked; renderSiteChromeInCanvas(); });
      $('hb-topbar-en').addEventListener('change', (e) => { h.top_bar_enabled = e.target.checked; renderSiteChromeInCanvas(); });
      $('hb-topbar-text').addEventListener('input', (e) => { h.top_bar_text = e.target.value; renderSiteChromeInCanvas(); });
    } else if (tab === 'menu') {
      $('hb-open-menu-builder')?.addEventListener('click', () => openHeaderMenuBuilder());
      els.panelContent.querySelectorAll('[data-hb-item-label]').forEach(inp => {
        inp.addEventListener('input', (e) => {
          h.menu_items[Number(inp.dataset.hbItemLabel)].label = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-hb-item-url]').forEach(inp => {
        inp.addEventListener('input', (e) => {
          h.menu_items[Number(inp.dataset.hbItemUrl)].url = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-hb-item-page]').forEach(sel => {
        sel.addEventListener('change', (e) => {
          const val = e.target.value;
          if (!val) return;
          const idx = Number(sel.dataset.hbItemPage);
          const opt = e.target.options[e.target.selectedIndex];
          h.menu_items[idx].url = val;
          if (!h.menu_items[idx].label || h.menu_items[idx].label === 'New Link') {
            h.menu_items[idx].label = opt.textContent;
          }
          renderHeaderBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-hb-sub-add]').forEach(btn => {
        btn.addEventListener('click', () => {
          const it = h.menu_items[Number(btn.dataset.hbSubAdd)];
          if (!Array.isArray(it.children)) it.children = [];
          it.children.push({ label: 'Submenu Link', url: '#' });
          renderHeaderBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-hb-sub-label]').forEach(inp => {
        const [pi, ci] = inp.dataset.hbSubLabel.split(':').map(Number);
        inp.addEventListener('input', (e) => { h.menu_items[pi].children[ci].label = e.target.value; renderSiteChromeInCanvas(); });
      });
      els.panelContent.querySelectorAll('[data-hb-sub-url]').forEach(inp => {
        const [pi, ci] = inp.dataset.hbSubUrl.split(':').map(Number);
        inp.addEventListener('input', (e) => { h.menu_items[pi].children[ci].url = e.target.value; renderSiteChromeInCanvas(); });
      });
      els.panelContent.querySelectorAll('[data-hb-sub-del]').forEach(btn => {
        const [pi, ci] = btn.dataset.hbSubDel.split(':').map(Number);
        btn.addEventListener('click', () => {
          h.menu_items[pi].children.splice(ci, 1);
          renderHeaderBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-hb-item-del]').forEach(btn => {
        btn.addEventListener('click', () => {
          h.menu_items.splice(Number(btn.dataset.hbItemDel), 1);
          renderHeaderBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      $('hb-add-item').addEventListener('click', () => {
        h.menu_items.push({ label: 'New Link', url: '#' });
        renderHeaderBuilderPanel();
        renderSiteChromeInCanvas();
      });
      $('hb-cta-en').addEventListener('change', (e) => { h.show_cta = e.target.checked; renderSiteChromeInCanvas(); });
      $('hb-cta-text').addEventListener('input', (e) => { h.cta_text = e.target.value; renderSiteChromeInCanvas(); });
      $('hb-cta-link').addEventListener('input', (e) => { h.cta_link = e.target.value; renderSiteChromeInCanvas(); });
    } else {
      bindColorField('hb-bg', (v) => { h.bg_color = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-text', (v) => { h.text_color = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-accent', (v) => { h.accent_color = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-border-col', (v) => { h.border_color = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-scroll-bg', (v) => { h.scrolled_bg = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-scroll-text', (v) => { h.scrolled_text_color = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-tb-bg', (v) => { h.top_bar_bg = v; renderSiteChromeInCanvas(); });
      bindColorField('hb-tb-col', (v) => { h.top_bar_color = v; renderSiteChromeInCanvas(); });
    }
  }

  function renderFooterBuilderPanel() {
    setHeaderTitle('Footer Builder');
    const chrome = ensureSiteChrome();
    const f = chrome.footer;
    if (!Array.isArray(f.columns)) f.columns = [];
    if (!Array.isArray(f.socials)) f.socials = [];
    const tab = state.footerBuilderTab || 'layout';
    const layouts = window.EmbroiderySiteChrome?.FOOTER_LAYOUTS || [
      { id: 'columns-4', label: '4 Columns', desc: 'Brand + 3 link columns' },
      { id: 'columns-3', label: '3 Columns', desc: 'Brand + 2 link columns' },
      { id: 'centered', label: 'Centered', desc: 'Logo, inline nav & socials' },
      { id: 'minimal', label: 'Minimal', desc: 'Single compact horizontal row' }
    ];

    let bodyHtml = '';
    if (tab === 'layout') {
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <label class="emb-chrome-toggle-row">
            <span><strong>Enable Site Footer</strong></span>
            <input type="checkbox" id="fb-enabled" ${f.enabled !== false ? 'checked' : ''} />
          </label>
          <div class="emb-controls-heading" style="margin-top:8px;"><span>Footer Layout</span></div>
          <div class="emb-chrome-layout-grid">
            ${layouts.map(l => `<button type="button" class="emb-chrome-layout-card ${f.layout === l.id ? 'active' : ''}" data-fb-layout="${l.id}">
              ${footerWireframeHtml(l.id)}
              <div class="emb-chrome-layout-name">${escapeHtml(l.label)}</div>
              <div class="emb-chrome-layout-desc">${escapeHtml(l.desc)}</div>
            </button>`).join('')}
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Brand Name</label>
            <input type="text" id="fb-brand" class="emb-control-input" value="${escapeHtml(f.brand_name || '')}" />
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Logo URL</label>
            <div class="emb-media-inline-row">
              <input type="text" id="fb-logo" class="emb-control-input" value="${escapeHtml(f.logo_url || '')}" />
              <button type="button" class="emb-media-inline-btn" id="fb-logo-media" title="Choose Footer Logo"><i class="fa fa-picture-o"></i> Media</button>
            </div>
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Description</label>
            <textarea id="fb-desc" class="emb-control-input" rows="3">${escapeHtml(f.description || '')}</textarea>
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Copyright Line</label>
            <input type="text" id="fb-copy" class="emb-control-input" value="${escapeHtml(f.copyright || '')}" />
          </div>
          <div class="emb-control-field">
            <label class="emb-control-label">Container Width</label>
            <select id="fb-width" class="emb-control-select">
              <option value="boxed" ${f.width_mode !== 'full' ? 'selected' : ''}>Boxed (1180px)</option>
              <option value="full" ${f.width_mode === 'full' ? 'selected' : ''}>Full Width</option>
            </select>
          </div>
          <label class="emb-chrome-toggle-row"><span>Top Border</span><input type="checkbox" id="fb-border" ${f.has_border !== false ? 'checked' : ''} /></label>
        </div>`;
    } else if (tab === 'columns') {
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <div class="emb-controls-heading"><span>Link Columns (${f.columns.length})</span></div>
          ${f.columns.map((col, ci) => `<div class="emb-chrome-repeater-card">
            <div class="emb-chrome-repeater-head">
              <input type="text" class="emb-control-input" data-fb-col-title="${ci}" value="${escapeHtml(col.title || '')}" placeholder="Column Heading" style="padding:4px 6px;font-weight:600;" />
              <button type="button" class="emb-chrome-icon-btn" data-fb-col-del="${ci}" title="Delete Column"><i class="fa fa-trash"></i></button>
            </div>
            ${(col.links || []).map((lnk, li) => `<div class="emb-chrome-link-row">
              <input type="text" class="emb-control-input" data-fb-lnk-label="${ci}:${li}" value="${escapeHtml(lnk.label || '')}" placeholder="Label" />
              <input type="text" class="emb-control-input" data-fb-lnk-url="${ci}:${li}" value="${escapeHtml(lnk.url || '#')}" placeholder="URL" />
              <button type="button" class="emb-chrome-icon-btn" data-fb-lnk-del="${ci}:${li}" title="Remove"><i class="fa fa-times"></i></button>
            </div>`).join('')}
            <button type="button" class="emb-btn-sm" data-fb-lnk-add="${ci}" style="font-size:11px;padding:4px 8px;"><i class="fa fa-plus"></i> Add Link</button>
          </div>`).join('')}
          <button type="button" id="fb-col-add" class="emb-btn-sm accent" style="width:100%;justify-content:center;"><i class="fa fa-plus"></i> Add Column</button>
        </div>
        <div class="emb-controls-section">
          <div class="emb-controls-heading"><span>Social Icons</span></div>
          <label class="emb-chrome-toggle-row"><span>Show Social Icons</span><input type="checkbox" id="fb-soc-en" ${f.show_socials !== false ? 'checked' : ''} /></label>
          ${f.socials.map((so, si) => `<div class="emb-chrome-link-row" style="grid-template-columns:auto 1fr auto;">
            <button type="button" class="emb-chrome-icon-btn" data-fb-soc-icon="${si}" title="Choose Icon"><i class="${escapeHtml(so.icon || 'fa fa-link')}"></i></button>
            <input type="text" class="emb-control-input" data-fb-soc-url="${si}" value="${escapeHtml(so.url || '#')}" placeholder="https://..." />
            <button type="button" class="emb-chrome-icon-btn" data-fb-soc-del="${si}" title="Remove"><i class="fa fa-trash"></i></button>
          </div>`).join('')}
          <button type="button" id="fb-soc-add" class="emb-btn-sm" style="width:100%;justify-content:center;margin-top:4px;"><i class="fa fa-plus"></i> Add Social Icon</button>
        </div>`;
    } else {
      bodyHtml = `
        <div class="emb-controls-section" style="margin-top:0;">
          <div class="emb-controls-heading"><span>Footer Colors</span></div>
          ${colorFieldHtml('fb-bg', 'Background Color', f.bg_color)}
          ${colorFieldHtml('fb-bottom-bg', 'Copyright Bar BG', f.bottom_bg)}
          ${colorFieldHtml('fb-heading', 'Heading Color', f.heading_color)}
          ${colorFieldHtml('fb-text', 'Text & Link Color', f.text_color)}
          ${colorFieldHtml('fb-accent', 'Accent / Hover Color', f.accent_color)}
          ${colorFieldHtml('fb-border-col', 'Border Color', f.border_color)}
        </div>`;
    }

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab ${tab === 'layout' ? 'active' : ''}" data-fb-tab="layout">Layout</div>
        <div class="emb-panel-nav-tab ${tab === 'columns' ? 'active' : ''}" data-fb-tab="columns">Columns</div>
        <div class="emb-panel-nav-tab ${tab === 'style' ? 'active' : ''}" data-fb-tab="style">Style</div>
      </div>
      <div style="padding:12px 15px 15px;">
        ${bodyHtml}
        <div class="emb-chrome-sticky-bar">
          <button type="button" class="emb-btn-sm" id="fb-back"><i class="fa fa-arrow-left"></i> Menu</button>
          <button type="button" class="emb-btn-sm success" id="fb-save"><i class="fa fa-check"></i> Save Footer</button>
        </div>
      </div>`;

    els.panelContent.querySelectorAll('[data-fb-tab]').forEach(el => {
      el.addEventListener('click', () => {
        state.footerBuilderTab = el.dataset.fbTab;
        renderFooterBuilderPanel();
      });
    });

    $('fb-back')?.addEventListener('click', () => {
      state.panelMode = 'menu';
      renderPanel();
      renderSiteChromeInCanvas();
    });
    $('fb-save')?.addEventListener('click', () => saveSiteChrome('Footer saved globally'));

    if (tab === 'layout') {
      $('fb-enabled').addEventListener('change', (e) => { f.enabled = e.target.checked; renderSiteChromeInCanvas(); });
      els.panelContent.querySelectorAll('[data-fb-layout]').forEach(btn => {
        btn.addEventListener('click', () => {
          f.layout = btn.dataset.fbLayout;
          renderFooterBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      $('fb-brand').addEventListener('input', (e) => { f.brand_name = e.target.value; renderSiteChromeInCanvas(); });
      $('fb-logo').addEventListener('input', (e) => { f.logo_url = e.target.value; renderSiteChromeInCanvas(); });
      $('fb-logo-media')?.addEventListener('click', () => {
        window.EmbroideryMedia?.open({
          value: f.logo_url || '',
          title: 'Choose Footer Logo',
          onSelect: (item) => { f.logo_url = item.url; renderFooterBuilderPanel(); renderSiteChromeInCanvas(); }
        });
      });
      $('fb-desc').addEventListener('input', (e) => { f.description = e.target.value; renderSiteChromeInCanvas(); });
      $('fb-copy').addEventListener('input', (e) => { f.copyright = e.target.value; renderSiteChromeInCanvas(); });
      $('fb-width').addEventListener('change', (e) => { f.width_mode = e.target.value; renderSiteChromeInCanvas(); });
      $('fb-border').addEventListener('change', (e) => { f.has_border = e.target.checked; renderSiteChromeInCanvas(); });
    } else if (tab === 'columns') {
      els.panelContent.querySelectorAll('[data-fb-col-title]').forEach(inp => {
        inp.addEventListener('input', (e) => {
          f.columns[Number(inp.dataset.fbColTitle)].title = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-col-del]').forEach(btn => {
        btn.addEventListener('click', () => {
          f.columns.splice(Number(btn.dataset.fbColDel), 1);
          renderFooterBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-lnk-label]').forEach(inp => {
        const [ci, li] = inp.dataset.fbLnkLabel.split(':').map(Number);
        inp.addEventListener('input', (e) => {
          f.columns[ci].links[li].label = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-lnk-url]').forEach(inp => {
        const [ci, li] = inp.dataset.fbLnkUrl.split(':').map(Number);
        inp.addEventListener('input', (e) => {
          f.columns[ci].links[li].url = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-lnk-del]').forEach(btn => {
        const [ci, li] = btn.dataset.fbLnkDel.split(':').map(Number);
        btn.addEventListener('click', () => {
          f.columns[ci].links.splice(li, 1);
          renderFooterBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-lnk-add]').forEach(btn => {
        btn.addEventListener('click', () => {
          const col = f.columns[Number(btn.dataset.fbLnkAdd)];
          if (!Array.isArray(col.links)) col.links = [];
          col.links.push({ label: 'New Link', url: '#' });
          renderFooterBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      $('fb-col-add').addEventListener('click', () => {
        if (f.columns.length >= 4) {
          showToast('Maximum 4 link columns');
          return;
        }
        f.columns.push({ title: 'Links', links: [{ label: 'Link 1', url: '#' }] });
        renderFooterBuilderPanel();
        renderSiteChromeInCanvas();
      });
      $('fb-soc-en').addEventListener('change', (e) => { f.show_socials = e.target.checked; renderSiteChromeInCanvas(); });
      els.panelContent.querySelectorAll('[data-fb-soc-icon]').forEach(btn => {
        const si = Number(btn.dataset.fbSocIcon);
        btn.addEventListener('click', () => {
          if (typeof openIconPicker === 'function') {
            openIconPicker({
              value: f.socials[si].icon || 'fa fa-link',
              title: 'Choose Social Icon',
              onSelect: (newIcon) => {
                f.socials[si].icon = newIcon;
                renderFooterBuilderPanel();
                renderSiteChromeInCanvas();
              }
            });
          }
        });
      });
      els.panelContent.querySelectorAll('[data-fb-soc-url]').forEach(inp => {
        inp.addEventListener('input', (e) => {
          f.socials[Number(inp.dataset.fbSocUrl)].url = e.target.value;
          renderSiteChromeInCanvas();
        });
      });
      els.panelContent.querySelectorAll('[data-fb-soc-del]').forEach(btn => {
        btn.addEventListener('click', () => {
          f.socials.splice(Number(btn.dataset.fbSocDel), 1);
          renderFooterBuilderPanel();
          renderSiteChromeInCanvas();
        });
      });
      $('fb-soc-add').addEventListener('click', () => {
        f.socials.push({ icon: 'fa fa-instagram', url: '#', label: 'Social' });
        renderFooterBuilderPanel();
        renderSiteChromeInCanvas();
      });
    } else {
      bindColorField('fb-bg', (v) => { f.bg_color = v; renderSiteChromeInCanvas(); });
      bindColorField('fb-bottom-bg', (v) => { f.bottom_bg = v; renderSiteChromeInCanvas(); });
      bindColorField('fb-heading', (v) => { f.heading_color = v; renderSiteChromeInCanvas(); });
      bindColorField('fb-text', (v) => { f.text_color = v; renderSiteChromeInCanvas(); });
      bindColorField('fb-accent', (v) => { f.accent_color = v; renderSiteChromeInCanvas(); });
      bindColorField('fb-border-col', (v) => { f.border_color = v; renderSiteChromeInCanvas(); });
    }
  }

  function renderSchemesColorPanel() {
    setHeaderTitle('Default Colors');
    const c = state.schemes?.colors || {};
    const fields = [
      ['primary', 'Primary'],
      ['secondary', 'Secondary'],
      ['text', 'Text'],
      ['accent', 'Accent']
    ];
    els.panelContent.innerHTML = `<div class="emb-controls-section" style="margin-top:0;">
      <div class="emb-controls-heading"><span>Global Color Palette</span></div>
      ${fields.map(([k, label]) => `<div class="emb-control-field">
        <label class="emb-control-label">${label}</label>
        <div class="emb-color-row">
          <input type="color" data-scheme-color="${k}" value="${escapeHtml(c[k] || '#495157')}" />
          <input type="text" class="emb-control-input" data-scheme-hex="${k}" value="${escapeHtml(c[k] || '#495157')}" />
        </div>
      </div>`).join('')}
      <button type="button" id="btn-save-schemes" class="emb-btn-sm success" style="margin-top:6px;"><i class="fa fa-check"></i> Apply Palette</button>
    </div>`;
    els.panelContent.querySelectorAll('[data-scheme-color]').forEach(inp => {
      inp.addEventListener('input', () => {
        const k = inp.dataset.schemeColor;
        state.schemes.colors[k] = inp.value;
        els.panelContent.querySelector(`[data-scheme-hex="${k}"]`).value = inp.value;
      });
    });
    $('btn-save-schemes').addEventListener('click', async () => {
      await api('/api/schemes', { method: 'PUT', body: JSON.stringify({ colors: state.schemes.colors }) });
      showToast('Default colors saved');
    });
  }

  function renderSchemesTypoPanel() {
    setHeaderTitle('Default Fonts');
    const t = state.schemes?.typography || {};
    const fonts = state.config?.fonts || ['Roboto'];
    const fields = [
      ['primary_font', 'Primary Headline'],
      ['secondary_font', 'Secondary Headline'],
      ['body_font', 'Body Text'],
      ['accent_font', 'Accent Text']
    ];
    els.panelContent.innerHTML = `<div class="emb-controls-section" style="margin-top:0;">
      <div class="emb-controls-heading"><span>Global Typography</span></div>
      ${fields.map(([k, label]) => `<div class="emb-control-field">
        <label class="emb-control-label">${label}</label>
        <select class="emb-control-select" data-scheme-font="${k}">
          ${fonts.map(f => `<option value="${escapeHtml(f)}" ${t[k] === f ? 'selected' : ''}>${escapeHtml(f)}</option>`).join('')}
        </select>
      </div>`).join('')}
      <button type="button" id="btn-save-typo" class="emb-btn-sm success" style="margin-top:6px;"><i class="fa fa-check"></i> Apply Fonts</button>
    </div>`;
    els.panelContent.querySelectorAll('[data-scheme-font]').forEach(sel => {
      sel.addEventListener('change', () => { state.schemes.typography[sel.dataset.schemeFont] = sel.value; });
    });
    $('btn-save-typo').addEventListener('click', async () => {
      await api('/api/schemes', { method: 'PUT', body: JSON.stringify({ typography: state.schemes.typography }) });
      showToast('Default fonts saved');
    });
  }

  function renderHistoryPanel() {
    setHeaderTitle('History');
    const body = state.historyTab === 'actions'
      ? `
        <div style="padding:10px;display:flex;gap:6px;background:#fff;border-bottom:1px solid #d5dadf;">
          <button type="button" id="btn-undo" class="emb-btn-sm" ${state.undoStack.length ? '' : 'disabled'}><i class="fa fa-undo"></i> Undo</button>
          <button type="button" id="btn-redo" class="emb-btn-sm" ${state.redoStack.length ? '' : 'disabled'}><i class="fa fa-repeat"></i> Redo</button>
        </div>
        ${state.historyLog.length
          ? state.historyLog.map((h, i) => `<div class="emb-history-item ${i === 0 ? 'active' : ''}">
              <div><div>${escapeHtml(h.label)}</div><div class="emb-history-meta">${escapeHtml(h.time)}</div></div>
              <i class="fa fa-check" style="color:#a4afb7;"></i>
            </div>`).join('')
          : '<div style="padding:18px;text-align:center;color:#818a91;font-size:12px;">No actions yet. Edit any element to start tracking history.</div>'}
      `
      : (state.revisions.length
        ? state.revisions.map(r => `<div class="emb-history-item" data-restore-rev="${escapeHtml(r.id)}">
            <div>
              <div>${escapeHtml(r.label)}</div>
              <div class="emb-history-meta">${new Date(r.createdAt).toLocaleString()} &middot; ${r.sectionCount} section(s)</div>
            </div>
            <button type="button" class="emb-btn-sm accent">Restore</button>
          </div>`).join('')
        : '<div style="padding:18px;text-align:center;color:#818a91;font-size:12px;">No saved revisions yet.</div>');

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab ${state.historyTab === 'actions' ? 'active' : ''}" data-htab="actions">Actions</div>
        <div class="emb-panel-nav-tab ${state.historyTab === 'revisions' ? 'active' : ''}" data-htab="revisions">Revisions</div>
      </div>
      ${body}
    `;

    els.panelContent.querySelectorAll('[data-htab]').forEach(tab => {
      tab.addEventListener('click', () => {
        state.historyTab = tab.dataset.htab;
        renderHistoryPanel();
      });
    });

    $('btn-undo')?.addEventListener('click', undo);
    $('btn-redo')?.addEventListener('click', redo);

    els.panelContent.querySelectorAll('[data-restore-rev]').forEach(row => {
      row.addEventListener('click', async () => {
        const revId = row.dataset.restoreRev;
        pushHistory('Before Revision Restore');
        const restored = await api(`/api/pages/${encodeURIComponent(state.currentPage.id)}/revisions/${encodeURIComponent(revId)}/restore`, { method: 'POST' });
        state.currentPage = restored;
        state.selected = null;
        renderCanvas();
        showToast('Revision restored');
      });
    });
  }

  // ---------- Element Inspector Panel ----------

  function renderInspectorPanel() {
    const node = getSelectedNode();
    if (!node) {
      state.panelMode = 'elements';
      return renderElementsPanel();
    }

    if (state.selected.type === 'section') {
      return renderSectionInspector(node);
    }
    if (state.selected.type === 'column') {
      return renderColumnInspector(node);
    }
    return renderWidgetInspector(node);
  }

  function renderSectionInspector(sec) {
    setHeaderTitle('Edit Section');
    const s = sec.settings || (sec.settings = {});
    const shapes = Object.keys(state.config?.shapes || {});
    const dev = state.device || 'desktop';
    const rPad = (dev !== 'desktop' && s.responsive?.[dev]) ? s.responsive[dev] : {};
    const devBadge = `<span class="emb-device-badge">${escapeHtml(dev)}</span>`;

    let bodyHtml = '';
    if (state.inspectorTab === 'layout') {
      bodyHtml = `<div class="emb-controls-section" style="margin-top:0;">
        <div class="emb-controls-heading"><span>Layout</span></div>
        <div class="emb-control-field">
          <label class="emb-control-label">Content Width</label>
          <select id="sec-width" class="emb-control-select">
            <option value="boxed" ${s.content_width !== 'full' ? 'selected' : ''}>Boxed (1140px)</option>
            <option value="full" ${s.content_width === 'full' ? 'selected' : ''}>Full Width</option>
          </select>
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label"><span>Padding ${devBadge}</span></label>
          <div class="emb-control-row-4">
            <div><input type="number" class="emb-control-input" data-sec-num="padding_top" value="${Number(rPad.padding_top ?? s.padding_top ?? 40)}" /><label>Top</label></div>
            <div><input type="number" class="emb-control-input" data-sec-num="padding_right" value="${Number(rPad.padding_right ?? s.padding_right ?? 24)}" /><label>Right</label></div>
            <div><input type="number" class="emb-control-input" data-sec-num="padding_bottom" value="${Number(rPad.padding_bottom ?? s.padding_bottom ?? 40)}" /><label>Bottom</label></div>
            <div><input type="number" class="emb-control-input" data-sec-num="padding_left" value="${Number(rPad.padding_left ?? s.padding_left ?? 24)}" /><label>Left</label></div>
          </div>
        </div>
        <div class="emb-control-field">
          <label class="emb-control-label">Responsive Visibility</label>
          <div class="emb-vis-row">
            <label><input type="checkbox" id="sec-hide-desktop" ${s.hide_desktop ? 'checked' : ''} /> Hide on Desktop</label>
            <label><input type="checkbox" id="sec-hide-tablet" ${s.hide_tablet ? 'checked' : ''} /> Hide on Tablet</label>
            <label><input type="checkbox" id="sec-hide-mobile" ${s.hide_mobile ? 'checked' : ''} /> Hide on Mobile</label>
          </div>
        </div>
        <button type="button" id="sec-save-block-btn" class="emb-btn-sm accent" style="width:100%;justify-content:center;margin-top:6px;"><i class="fa fa-bookmark"></i> Save Section as Block</button>
      </div>`;
    } else {
      bodyHtml = `<div class="emb-controls-section" style="margin-top:0;">
        <div class="emb-controls-heading"><span>Background</span></div>
        ${colorFieldHtml('sec-bg', 'Background Color', s.background_color || '#ffffff')}
        ${colorFieldHtml('sec-grad', 'Gradient End (Optional)', s.background_gradient || '')}
        <button type="button" id="sec-clear-grad" class="emb-btn-sm" style="margin-top:4px;">Clear Gradient</button>
      </div>
      <div class="emb-controls-section">
        <div class="emb-controls-heading"><span>Shape Divider — Top</span></div>
        <div class="emb-control-field">
          <select id="sec-shape-top" class="emb-control-select">
            <option value="none">None</option>
            ${shapes.map(sh => `<option value="${escapeHtml(sh)}" ${s.shape_divider_top === sh ? 'selected' : ''}>${escapeHtml(state.config.shapes[sh].title)}</option>`).join('')}
          </select>
        </div>
        ${colorFieldHtml('sec-shape-top-color', 'Color', s.shape_divider_top_color || '#ffffff')}
        ${rangeFieldHtml('sec-shape-top-height', 'Height', s.shape_divider_top_height || 40, 10, 160, 'px')}
        <label style="font-size:11px;color:#55595c;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="sec-shape-top-flip" ${s.shape_divider_top_flip ? 'checked' : ''} /> Flip Horizontally</label>
      </div>
      <div class="emb-controls-section">
        <div class="emb-controls-heading"><span>Shape Divider — Bottom</span></div>
        <div class="emb-control-field">
          <select id="sec-shape-bot" class="emb-control-select">
            <option value="none">None</option>
            ${shapes.map(sh => `<option value="${escapeHtml(sh)}" ${s.shape_divider_bottom === sh ? 'selected' : ''}>${escapeHtml(state.config.shapes[sh].title)}</option>`).join('')}
          </select>
        </div>
        ${colorFieldHtml('sec-shape-bot-color', 'Color', s.shape_divider_bottom_color || '#ffffff')}
        ${rangeFieldHtml('sec-shape-bot-height', 'Height', s.shape_divider_bottom_height || 40, 10, 160, 'px')}
        <label style="font-size:11px;color:#55595c;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="sec-shape-bot-flip" ${s.shape_divider_bottom_flip ? 'checked' : ''} /> Flip Horizontally</label>
      </div>`;
    }

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab ${state.inspectorTab === 'layout' ? 'active' : ''}" data-itab="layout">Layout</div>
        <div class="emb-panel-nav-tab ${state.inspectorTab !== 'layout' ? 'active' : ''}" data-itab="style">Style</div>
      </div>
      ${bodyHtml}
    `;

    els.panelContent.querySelectorAll('[data-itab]').forEach(t => {
      t.addEventListener('click', () => { state.inspectorTab = t.dataset.itab; renderSectionInspector(sec); });
    });

    $('sec-width')?.addEventListener('change', (e) => { s.content_width = e.target.value; renderCanvas(); });
    els.panelContent.querySelectorAll('[data-sec-num]').forEach(inp => {
      inp.addEventListener('input', () => {
        const key = inp.dataset.secNum;
        const val = Number(inp.value) || 0;
        if (dev === 'desktop') {
          s[key] = val;
        } else {
          if (!s.responsive) s.responsive = {};
          if (!s.responsive[dev]) s.responsive[dev] = {};
          s.responsive[dev][key] = val;
        }
        renderCanvas();
      });
    });
    $('sec-hide-desktop')?.addEventListener('change', (e) => { s.hide_desktop = e.target.checked; renderCanvas(); });
    $('sec-hide-tablet')?.addEventListener('change', (e) => { s.hide_tablet = e.target.checked; renderCanvas(); });
    $('sec-hide-mobile')?.addEventListener('change', (e) => { s.hide_mobile = e.target.checked; renderCanvas(); });
    $('sec-save-block-btn')?.addEventListener('click', () => saveSectionAsBlock(sec.id));

    bindColorField('sec-bg', (v) => { s.background_color = v; renderCanvas(); });
    bindColorField('sec-grad', (v) => { s.background_gradient = v; renderCanvas(); });
    $('sec-clear-grad')?.addEventListener('click', () => { s.background_gradient = ''; renderCanvas(); renderSectionInspector(sec); });

    $('sec-shape-top')?.addEventListener('change', (e) => { s.shape_divider_top = e.target.value; renderCanvas(); });
    bindColorField('sec-shape-top-color', (v) => { s.shape_divider_top_color = v; renderCanvas(); });
    bindRangeField('sec-shape-top-height', (v) => { s.shape_divider_top_height = v; renderCanvas(); }, 'px');
    $('sec-shape-top-flip')?.addEventListener('change', (e) => { s.shape_divider_top_flip = e.target.checked; renderCanvas(); });

    $('sec-shape-bot')?.addEventListener('change', (e) => { s.shape_divider_bottom = e.target.value; renderCanvas(); });
    bindColorField('sec-shape-bot-color', (v) => { s.shape_divider_bottom_color = v; renderCanvas(); });
    bindRangeField('sec-shape-bot-height', (v) => { s.shape_divider_bottom_height = v; renderCanvas(); }, 'px');
    $('sec-shape-bot-flip')?.addEventListener('change', (e) => { s.shape_divider_bottom_flip = e.target.checked; renderCanvas(); });
  }

  function renderColumnInspector(col) {
    setHeaderTitle('Edit Column');
    const s = col.settings || (col.settings = {});
    els.panelContent.innerHTML = `<div class="emb-controls-section" style="margin-top:0;">
      <div class="emb-controls-heading"><span>Column Style</span></div>
      ${rangeFieldHtml('col-width', 'Width', Number(col.width) || 100, 10, 100, '%')}
      ${rangeFieldHtml('col-pad', 'Padding', Number(s.padding) ?? 12, 0, 80, 'px')}
      ${colorFieldHtml('col-bg', 'Background Color', s.background_color || '#ffffff')}
      <button type="button" id="col-clear-bg" class="emb-btn-sm">Transparent Background</button>
    </div>`;
    bindRangeField('col-width', (v) => { col.width = v; renderCanvas(); }, '%');
    bindRangeField('col-pad', (v) => { s.padding = v; renderCanvas(); }, 'px');
    bindColorField('col-bg', (v) => { s.background_color = v; renderCanvas(); });
    $('col-clear-bg').addEventListener('click', () => { s.background_color = 'transparent'; renderCanvas(); });
  }

  function colorFieldHtml(id, label, val) {
    const safeHex = /^#[0-9a-fA-F]{6}$/.test(val) ? val : '#495157';
    return `<div class="emb-control-field">
      <label class="emb-control-label">${escapeHtml(label)}</label>
      <div class="emb-color-row">
        <input type="color" id="${id}" value="${safeHex}" />
        <input type="text" id="${id}-hex" class="emb-control-input" value="${escapeHtml(val || '')}" />
      </div>
    </div>`;
  }

  function bindColorField(id, onChange) {
    const picker = $(id);
    const hex = $(`${id}-hex`);
    if (!picker || !hex) return;
    picker.addEventListener('input', () => { hex.value = picker.value; onChange(picker.value); });
    hex.addEventListener('input', () => { onChange(hex.value); });
  }

  function rangeFieldHtml(id, label, val, min, max, unit) {
    return `<div class="emb-control-field">
      <label class="emb-control-label">${escapeHtml(label)}</label>
      <div class="emb-range-wrap">
        <input type="range" id="${id}" min="${min}" max="${max}" value="${Number(val) || 0}" />
        <span class="emb-range-val" id="${id}-val">${Number(val) || 0}${unit}</span>
      </div>
    </div>`;
  }

  function bindRangeField(id, onChange, unit) {
    const inp = $(id);
    const valEl = $(`${id}-val`);
    if (!inp) return;
    inp.addEventListener('input', () => {
      const n = Number(inp.value);
      if (valEl) valEl.textContent = `${n}${unit}`;
      onChange(n);
    });
  }

  function alignFieldHtml(id, val) {
    return `<div class="emb-control-field">
      <label class="emb-control-label">Alignment</label>
      <div class="emb-align-group" id="${id}">
        ${['left', 'center', 'right'].map(a => `<button type="button" class="emb-align-btn ${val === a ? 'active' : ''}" data-align="${a}"><i class="fa fa-align-${a}"></i></button>`).join('')}
      </div>
    </div>`;
  }

  function bindAlignField(id, onChange) {
    const group = $(id);
    if (!group) return;
    group.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', () => {
        group.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        onChange(btn.dataset.align);
      });
    });
  }

  function renderWidgetInspector(w) {
    const def = getWidgetDef(w.widgetType);
    const s = w.settings || (w.settings = {});
    setHeaderTitle(`Edit ${def ? def.title : w.widgetType}`);

    const fields = [];

    if (state.inspectorTab === 'content') {
      if ('title' in s && w.widgetType === 'heading') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title</label><textarea id="w-title" class="emb-control-textarea">${escapeHtml(s.title)}</textarea></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">HTML Tag</label><select id="w-tag" class="emb-control-select">${['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'].map(t => `<option value="${t}" ${s.header_size === t ? 'selected' : ''}>${t.toUpperCase()}</option>`).join('')}</select></div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'left'));
      }
      if (w.widgetType === 'text-editor') {
        const wysiwygMode = state.widgetUiState[w.id]?.editorMode || 'visual';
        fields.push(`<div class="emb-control-field">
          <label class="emb-control-label">Content (WYSIWYG)</label>
          <div class="emb-wysiwyg" id="emb-wysiwyg-box">
            <div class="emb-wysiwyg-tabs">
              <div class="emb-wysiwyg-mode-group">
                <button type="button" class="emb-wysiwyg-mode-btn ${wysiwygMode === 'visual' ? 'active' : ''}" data-wmode="visual">Visual</button>
                <button type="button" class="emb-wysiwyg-mode-btn ${wysiwygMode === 'html' ? 'active' : ''}" data-wmode="html">HTML</button>
              </div>
              <span style="font-size:10px;color:#818a91;">Rich Text</span>
            </div>
            ${wysiwygMode === 'visual' ? `
              <div class="emb-wysiwyg-toolbar" id="emb-wysiwyg-toolbar">
                <select id="emb-wysiwyg-block" class="emb-wysiwyg-select" title="Format">
                  <option value="p">Paragraph</option>
                  <option value="h2">Heading 2</option>
                  <option value="h3">Heading 3</option>
                  <option value="h4">Heading 4</option>
                  <option value="blockquote">Quote</option>
                  <option value="pre">Code Block</option>
                </select>
                <span class="emb-wysiwyg-sep"></span>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="bold" title="Bold"><i class="fa fa-bold"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="italic" title="Italic"><i class="fa fa-italic"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="underline" title="Underline"><i class="fa fa-underline"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="strikeThrough" title="Strikethrough"><i class="fa fa-strikethrough"></i></button>
                <span class="emb-wysiwyg-sep"></span>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="insertUnorderedList" title="Bullet List"><i class="fa fa-list-ul"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="insertOrderedList" title="Numbered List"><i class="fa fa-list-ol"></i></button>
                <span class="emb-wysiwyg-sep"></span>
                <label class="emb-wysiwyg-color" title="Text Color"><i class="fa fa-font"></i><input type="color" id="emb-wysiwyg-fg" value="${escapeHtml(/^#[0-9a-fA-F]{6}$/.test(s.text_color) ? s.text_color : '#495157')}" /></label>
                <label class="emb-wysiwyg-color" title="Highlight Color"><i class="fa fa-paint-brush"></i><input type="color" id="emb-wysiwyg-bg" value="#fff59d" /></label>
                <span class="emb-wysiwyg-sep"></span>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="justifyLeft" title="Align Left"><i class="fa fa-align-left"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="justifyCenter" title="Align Center"><i class="fa fa-align-center"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="justifyRight" title="Align Right"><i class="fa fa-align-right"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="justifyFull" title="Justify"><i class="fa fa-align-justify"></i></button>
                <span class="emb-wysiwyg-sep"></span>
                <button type="button" class="emb-wysiwyg-btn" id="emb-wysiwyg-link-btn" title="Insert Link"><i class="fa fa-link"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="unlink" title="Remove Link"><i class="fa fa-chain-broken"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="removeFormat" title="Clear Formatting"><i class="fa fa-eraser"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="undo" title="Undo"><i class="fa fa-undo"></i></button>
                <button type="button" class="emb-wysiwyg-btn" data-wcmd="redo" title="Redo"><i class="fa fa-repeat"></i></button>
              </div>
              <div id="emb-wysiwyg-link-bar" class="emb-wysiwyg-link-bar emb-hidden">
                <input type="url" id="emb-wysiwyg-link-url" placeholder="https://example.com" />
                <button type="button" id="emb-wysiwyg-link-apply" class="emb-btn-sm success">Apply</button>
                <button type="button" id="emb-wysiwyg-link-cancel" class="emb-btn-sm">Cancel</button>
              </div>
              <div id="emb-wysiwyg-surface" class="emb-wysiwyg-surface emb-richtext" contenteditable="true">${sanitizeRichHtml(s.text)}</div>
            ` : `
              <textarea id="emb-wysiwyg-source" class="emb-wysiwyg-source">${escapeHtml(s.text)}</textarea>
            `}
          </div>
          <div style="font-size:10px;color:#818a91;margin-top:4px;">Tip: Select text directly on the canvas for quick formatting.</div>
        </div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'left'));
      }
      if (w.widgetType === 'button') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Button Text</label><input id="w-btn-text" class="emb-control-input" value="${escapeHtml(s.text)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Link URL</label><input id="w-link" class="emb-control-input" value="${escapeHtml(s.link)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Size</label><select id="w-size" class="emb-control-select"><option value="sm" ${s.size === 'sm' ? 'selected' : ''}>Small</option><option value="md" ${s.size === 'md' ? 'selected' : ''}>Medium</option><option value="lg" ${s.size === 'lg' ? 'selected' : ''}>Large</option></select></div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'left'));
      }
      if (w.widgetType === 'image') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Image URL</label><div class="emb-media-inline-row"><input id="w-url" class="emb-control-input" value="${escapeHtml(s.url)}" /><button type="button" id="w-url-media" class="emb-media-inline-btn" title="Open Media Library"><i class="fa fa-picture-o"></i> Media</button></div></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Caption</label><input id="w-caption" class="emb-control-input" value="${escapeHtml(s.caption)}" /></div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'center'));
      }
      if (w.widgetType === 'video') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">YouTube / Vimeo URL</label><input id="w-url" class="emb-control-input" value="${escapeHtml(s.url)}" /></div>`);
      }
      if (w.widgetType === 'divider') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Style</label><select id="w-div-style" class="emb-control-select">${['solid', 'dashed', 'dotted', 'double'].map(st => `<option value="${st}" ${s.style === st ? 'selected' : ''}>${st}</option>`).join('')}</select></div>`);
        fields.push(rangeFieldHtml('w-div-weight', 'Weight', s.weight || 1, 1, 10, 'px'));
        fields.push(rangeFieldHtml('w-div-width', 'Width', s.width || 100, 10, 100, '%'));
        fields.push(rangeFieldHtml('w-div-gap', 'Gap', s.gap || 15, 2, 50, 'px'));
      }
      if (w.widgetType === 'spacer') {
        fields.push(rangeFieldHtml('w-space', 'Space', s.space || 40, 10, 240, 'px'));
      }
      if (w.widgetType === 'google_maps') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Location</label><input id="w-address" class="emb-control-input" value="${escapeHtml(s.address)}" /></div>`);
        fields.push(rangeFieldHtml('w-zoom', 'Zoom', s.zoom || 12, 1, 18, ''));
        fields.push(rangeFieldHtml('w-height', 'Height', s.height || 240, 120, 500, 'px'));
      }
      if (w.widgetType === 'icon') {
        fields.push(iconPickerFieldHtml('w-icon-cls', 'Icon', s.icon));
        fields.push(alignFieldHtml('w-align', s.align || 'center'));
      }
      if (w.widgetType === 'icon-box' || w.widgetType === 'image-box') {
        if (w.widgetType === 'icon-box') {
          fields.push(iconPickerFieldHtml('w-icon-cls', 'Icon', s.icon));
        } else {
          fields.push(`<div class="emb-control-field"><label class="emb-control-label">Image URL</label><div class="emb-media-inline-row"><input id="w-img-url" class="emb-control-input" value="${escapeHtml(s.image)}" /><button type="button" id="w-img-media" class="emb-media-inline-btn" title="Open Media Library"><i class="fa fa-picture-o"></i> Media</button></div></div>`);
        }
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title</label><input id="w-box-title" class="emb-control-input" value="${escapeHtml(s.title_text)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Description</label><textarea id="w-box-desc" class="emb-control-textarea">${escapeHtml(s.description_text)}</textarea></div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'center'));
      }
      if (w.widgetType === 'counter') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Ending Number</label><input type="number" id="w-end" class="emb-control-input" value="${Number(s.ending_number) || 0}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Prefix</label><input id="w-prefix" class="emb-control-input" value="${escapeHtml(s.prefix)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Suffix</label><input id="w-suffix" class="emb-control-input" value="${escapeHtml(s.suffix)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title</label><input id="w-ctitle" class="emb-control-input" value="${escapeHtml(s.title)}" /></div>`);
      }
      if (w.widgetType === 'progress') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title</label><input id="w-ptitle" class="emb-control-input" value="${escapeHtml(s.title)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Inner Text</label><input id="w-pinner" class="emb-control-input" value="${escapeHtml(s.inner_text)}" /></div>`);
        fields.push(rangeFieldHtml('w-pct', 'Percentage', s.percent || 0, 0, 100, '%'));
      }
      if (w.widgetType === 'testimonial') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Content</label><textarea id="w-tcontent" class="emb-control-textarea">${escapeHtml(s.content)}</textarea></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Name</label><input id="w-tname" class="emb-control-input" value="${escapeHtml(s.name)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title / Role</label><input id="w-tjob" class="emb-control-input" value="${escapeHtml(s.job)}" /></div>`);
        fields.push(alignFieldHtml('w-align', s.align || 'center'));
      }
      if (w.widgetType === 'alert') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Type</label><select id="w-atype" class="emb-control-select">${['info', 'success', 'warning', 'danger'].map(t => `<option value="${t}" ${s.alert_type === t ? 'selected' : ''}>${t}</option>`).join('')}</select></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Title</label><input id="w-atitle" class="emb-control-input" value="${escapeHtml(s.alert_title)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Description</label><textarea id="w-adesc" class="emb-control-textarea">${escapeHtml(s.alert_description)}</textarea></div>`);
      }
      if (w.widgetType === 'audio') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Track Title</label><input id="w-aud-title" class="emb-control-input" value="${escapeHtml(s.title)}" /></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">SoundCloud URL</label><input id="w-url" class="emb-control-input" value="${escapeHtml(s.url)}" /></div>`);
      }
      if (w.widgetType === 'html') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">HTML Code (sandboxed)</label><textarea id="w-html" class="emb-control-textarea" style="min-height:140px;font-family:monospace;">${escapeHtml(s.html)}</textarea></div>`);
      }
      if (w.widgetType === 'menu-anchor') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Anchor ID</label><input id="w-anchor" class="emb-control-input" value="${escapeHtml(s.anchor)}" /></div>`);
      }
      if (w.widgetType === 'shortcode') {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Shortcode</label><input id="w-shortcode" class="emb-control-input" value="${escapeHtml(s.shortcode)}" /></div>`);
      }
      if (w.widgetType === 'icon-list') {
        fields.push(`<div class="emb-control-label">List Items</div>`);
        (s.items || []).forEach((it, idx) => {
          fields.push(`<div class="emb-repeater-item">
            <div class="emb-repeater-head"><span>Item #${idx + 1}</span><button type="button" class="emb-btn-sm danger" data-del-list-item="${idx}"><i class="fa fa-trash"></i></button></div>
            <input class="emb-control-input" data-list-text="${idx}" value="${escapeHtml(it.text)}" />
          </div>`);
        });
        fields.push(`<button type="button" id="w-add-list-item" class="emb-btn-sm success"><i class="fa fa-plus"></i> Add Item</button>`);
      }
      if (w.widgetType === 'tabs') {
        (s.tabs || []).forEach((t, idx) => {
          fields.push(`<div class="emb-repeater-item">
            <div class="emb-repeater-head"><span>Tab #${idx + 1}</span><button type="button" class="emb-btn-sm danger" data-del-tab="${idx}"><i class="fa fa-trash"></i></button></div>
            <input class="emb-control-input" style="margin-bottom:4px;" data-tab-title="${idx}" value="${escapeHtml(t.tab_title)}" />
            <textarea class="emb-control-textarea" data-tab-content="${idx}">${escapeHtml(t.tab_content)}</textarea>
          </div>`);
        });
        fields.push(`<button type="button" id="w-add-tab" class="emb-btn-sm success"><i class="fa fa-plus"></i> Add Tab</button>`);
      }
      if (w.widgetType === 'accordion' || w.widgetType === 'toggle') {
        (s.items || []).forEach((it, idx) => {
          fields.push(`<div class="emb-repeater-item">
            <div class="emb-repeater-head"><span>Item #${idx + 1}</span><button type="button" class="emb-btn-sm danger" data-del-acc="${idx}"><i class="fa fa-trash"></i></button></div>
            <input class="emb-control-input" style="margin-bottom:4px;" data-acc-title="${idx}" value="${escapeHtml(it.title)}" />
            <textarea class="emb-control-textarea" data-acc-content="${idx}">${escapeHtml(it.content)}</textarea>
          </div>`);
        });
        fields.push(`<button type="button" id="w-add-acc" class="emb-btn-sm success"><i class="fa fa-plus"></i> Add Item</button>`);
      }
      if (w.widgetType === 'banner-slider' && window.EmbroideryBannerSlider) {
        const BS = window.EmbroideryBannerSlider;
        const cfg = BS.normalizeSettings(s);
        fields.push(`<div class="emb-control-field" style="background:#f7f7f7;border:1px solid #d5dadf;border-radius:3px;padding:10px;text-align:center;">
          <div style="font-size:12px;font-weight:700;color:#495157;margin-bottom:4px;">Banner Slider Studio</div>
          <div style="font-size:11px;color:#6d7882;margin-bottom:10px;">${cfg.slides.length} slides &middot; ${escapeHtml(cfg.display_mode)} &middot; ${escapeHtml(cfg.transition)}</div>
          <button type="button" id="w-open-banner-builder" class="emb-btn-sm accent" style="width:100%;justify-content:center;padding:8px 12px;"><i class="fa fa-sliders"></i> Open Slider Builder</button>
        </div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Quick Preset</label><select id="w-bs-preset" class="emb-control-select">${Object.entries(BS.PRESETS).map(([k, p]) => `<option value="${escapeHtml(k)}" ${cfg.preset === k ? 'selected' : ''}>${escapeHtml(p.label)}</option>`).join('')}</select></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Display Mode</label><select id="w-bs-mode" class="emb-control-select">${BS.DISPLAY_MODES.map(m => `<option value="${escapeHtml(m.id)}" ${cfg.display_mode === m.id ? 'selected' : ''}>${escapeHtml(m.label)}</option>`).join('')}</select></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Slide Style</label><select id="w-bs-style" class="emb-control-select">${BS.SLIDE_STYLES.map(st => `<option value="${escapeHtml(st.id)}" ${cfg.slide_style === st.id ? 'selected' : ''}>${escapeHtml(st.label)}</option>`).join('')}</select></div>`);
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Transition</label><select id="w-bs-trans" class="emb-control-select">${BS.TRANSITIONS.map(t => `<option value="${escapeHtml(t.id)}" ${cfg.transition === t.id ? 'selected' : ''}>${escapeHtml(t.label)}</option>`).join('')}</select></div>`);
        fields.push(rangeFieldHtml('w-bs-height', 'Height', cfg.height, 240, 760, 'px'));
        fields.push(`<div class="emb-control-field"><label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#495157;cursor:pointer;"><input type="checkbox" id="w-bs-autoplay" ${cfg.autoplay ? 'checked' : ''} style="accent-color:#B7084E;" /> Autoplay Slides</label></div>`);
      }
    } else if (state.inspectorTab === 'style') {
      if ('title_color' in s) fields.push(colorFieldHtml('w-title-color', 'Title Color', s.title_color));
      if ('text_color' in s) fields.push(colorFieldHtml('w-text-color', 'Text Color', s.text_color));
      if ('background_color' in s) fields.push(colorFieldHtml('w-bg-color', 'Background Color', s.background_color));
      if ('primary_color' in s) fields.push(colorFieldHtml('w-primary-color', 'Primary Color', s.primary_color));
      if ('number_color' in s) fields.push(colorFieldHtml('w-num-color', 'Number Color', s.number_color));
      if ('bar_color' in s) fields.push(colorFieldHtml('w-bar-color', 'Bar Color', s.bar_color));
      if ('icon_color' in s) fields.push(colorFieldHtml('w-icon-color', 'Icon Color', s.icon_color));
      if ('color' in s) fields.push(colorFieldHtml('w-color', 'Color', s.color));
      if ('accent_color' in s) fields.push(colorFieldHtml('w-accent-color', 'Accent Color', s.accent_color));
      if ('font_family' in s) {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Font Family</label><select id="w-font" class="emb-control-select">${(state.config.fonts || []).map(f => `<option value="${escapeHtml(f)}" ${s.font_family === f ? 'selected' : ''}>${escapeHtml(f)}</option>`).join('')}</select></div>`);
      }
      if ('font_size' in s) {
        const wDev = state.device || 'desktop';
        const fsVal = (wDev !== 'desktop' && s.responsive?.[wDev]?.font_size) ? s.responsive[wDev].font_size : s.font_size;
        fields.push(rangeFieldHtml('w-font-size', `Font Size (${wDev})`, fsVal, 10, 72, 'px'));
      }
      if ('font_weight' in s) {
        fields.push(`<div class="emb-control-field"><label class="emb-control-label">Weight</label><select id="w-font-weight" class="emb-control-select">${['300', '400', '500', '600', '700'].map(wt => `<option value="${wt}" ${s.font_weight === wt ? 'selected' : ''}>${wt}</option>`).join('')}</select></div>`);
      }
      if ('size' in s && w.widgetType === 'icon') fields.push(rangeFieldHtml('w-icon-size', 'Icon Size', s.size, 16, 120, 'px'));
      if ('width' in s && w.widgetType === 'image') fields.push(rangeFieldHtml('w-img-width', 'Width', s.width, 10, 100, '%'));
      if ('border_radius' in s) fields.push(rangeFieldHtml('w-radius', 'Border Radius', s.border_radius, 0, 50, 'px'));
    } else {
      fields.push(`<div class="emb-control-field"><label class="emb-control-label">Entrance Animation</label><select id="w-anim" class="emb-control-select">${(state.config.animations || ['none']).map(a => `<option value="${a}" ${s.animation === a ? 'selected' : ''}>${a}</option>`).join('')}</select></div>`);
      fields.push(`<div class="emb-control-field"><label class="emb-control-label">Responsive Visibility</label><div class="emb-vis-row">
        <label><input type="checkbox" id="w-hide-desktop" ${s.hide_desktop ? 'checked' : ''} /> Hide on Desktop</label>
        <label><input type="checkbox" id="w-hide-tablet" ${s.hide_tablet ? 'checked' : ''} /> Hide on Tablet</label>
        <label><input type="checkbox" id="w-hide-mobile" ${s.hide_mobile ? 'checked' : ''} /> Hide on Mobile</label>
      </div></div>`);
      fields.push(`<div class="emb-control-field" style="display:flex;gap:6px;flex-wrap:wrap;">
        <button type="button" id="w-copy-style-btn" class="emb-btn-sm"><i class="fa fa-paint-brush"></i> Copy Style</button>
        ${state.copiedStyle && state.copiedStyle.widgetType === w.widgetType ? `<button type="button" id="w-paste-style-btn" class="emb-btn-sm accent"><i class="fa fa-clipboard"></i> Paste Style</button>` : ''}
      </div>`);
      fields.push(`<div class="emb-control-field" style="display:flex;gap:8px;">
        <button type="button" id="w-dup-btn" class="emb-btn-sm"><i class="eicon-clone"></i> Duplicate</button>
        <button type="button" id="w-del-btn" class="emb-btn-sm danger"><i class="eicon-trash"></i> Delete</button>
      </div>`);
    }

    els.panelContent.innerHTML = `
      <div class="emb-panel-nav">
        <div class="emb-panel-nav-tab ${state.inspectorTab === 'content' ? 'active' : ''}" data-itab="content">Content</div>
        <div class="emb-panel-nav-tab ${state.inspectorTab === 'style' ? 'active' : ''}" data-itab="style">Style</div>
        <div class="emb-panel-nav-tab ${state.inspectorTab === 'advanced' ? 'active' : ''}" data-itab="advanced">Advanced</div>
      </div>
      <div class="emb-controls-section" style="margin-top:0;">
        ${fields.join('') || '<div style="font-size:12px;color:#818a91;">No additional settings in this tab.</div>'}
      </div>
    `;

    els.panelContent.querySelectorAll('[data-itab]').forEach(t => {
      t.addEventListener('click', () => { state.inspectorTab = t.dataset.itab; renderWidgetInspector(w); });
    });

    const bind = (id, key, transform = v => v) => {
      const el = $(id);
      if (!el) return;
      el.addEventListener('input', () => { s[key] = transform(el.value); renderCanvas(); });
    };

    bind('w-title', 'title');
    bind('w-tag', 'header_size');
    bind('w-text', 'text');

    // Bind WYSIWYG editor controls in inspector
    const wBox = $('emb-wysiwyg-box');
    if (wBox && w.widgetType === 'text-editor') {
      wBox.querySelectorAll('[data-wmode]').forEach(btn => {
        btn.addEventListener('click', () => {
          const mode = btn.dataset.wmode;
          state.widgetUiState[w.id] = { ...(state.widgetUiState[w.id] || {}), editorMode: mode };
          renderWidgetInspector(w);
        });
      });

      const surface = $('emb-wysiwyg-surface');
      const source = $('emb-wysiwyg-source');
      let savedRange = null;

      if (surface) {
        const syncFromSurface = () => {
          const cleaned = sanitizeRichHtml(surface.innerHTML);
          s.text = cleaned;
          updateCanvasRichText(w.id, cleaned);
        };

        const captureRange = () => {
          const sel = window.getSelection();
          if (sel && sel.rangeCount > 0 && surface.contains(sel.anchorNode)) {
            savedRange = sel.getRangeAt(0).cloneRange();
          }
        };

        const restoreRange = () => {
          surface.focus();
          if (savedRange) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedRange);
          }
        };

        surface.addEventListener('input', syncFromSurface);
        surface.addEventListener('mouseup', captureRange);
        surface.addEventListener('keyup', captureRange);
        surface.addEventListener('blur', () => {
          const cleaned = sanitizeRichHtml(surface.innerHTML);
          if (s.text !== cleaned) {
            pushHistory('Edited Text');
            s.text = cleaned;
            updateCanvasRichText(w.id, cleaned);
          }
        });

        const toolbar = $('emb-wysiwyg-toolbar');
        toolbar?.addEventListener('mousedown', (e) => {
          if (e.target.tagName !== 'SELECT' && e.target.tagName !== 'INPUT') {
            e.preventDefault();
            captureRange();
          }
        });

        toolbar?.querySelectorAll('[data-wcmd]').forEach(btn => {
          btn.addEventListener('click', () => {
            restoreRange();
            execRichCommand(btn.dataset.wcmd);
            syncFromSurface();
          });
        });

        $('emb-wysiwyg-block')?.addEventListener('change', (e) => {
          restoreRange();
          execRichCommand('formatBlock', e.target.value);
          syncFromSurface();
        });

        $('emb-wysiwyg-fg')?.addEventListener('input', (e) => {
          restoreRange();
          execRichCommand('foreColor', e.target.value);
          syncFromSurface();
        });

        $('emb-wysiwyg-bg')?.addEventListener('input', (e) => {
          restoreRange();
          execRichCommand('hiliteColor', e.target.value);
          syncFromSurface();
        });

        const linkBar = $('emb-wysiwyg-link-bar');
        const linkInput = $('emb-wysiwyg-link-url');
        $('emb-wysiwyg-link-btn')?.addEventListener('click', () => {
          captureRange();
          linkBar.classList.remove('emb-hidden');
          linkInput.value = 'https://';
          linkInput.focus();
          linkInput.select();
        });
        $('emb-wysiwyg-link-cancel')?.addEventListener('click', () => {
          linkBar.classList.add('emb-hidden');
        });
        $('emb-wysiwyg-link-apply')?.addEventListener('click', () => {
          const url = safeUrl(linkInput.value);
          linkBar.classList.add('emb-hidden');
          restoreRange();
          if (url && url !== '#') {
            execRichCommand('createLink', url);
            syncFromSurface();
          }
        });
      }

      if (source) {
        source.addEventListener('input', () => {
          const cleaned = sanitizeRichHtml(source.value);
          s.text = cleaned;
          updateCanvasRichText(w.id, cleaned);
        });
        source.addEventListener('blur', () => {
          const cleaned = sanitizeRichHtml(source.value);
          s.text = cleaned;
          source.value = cleaned;
          updateCanvasRichText(w.id, cleaned);
        });
      }
    }
    bind('w-btn-text', 'text');
    bind('w-link', 'link');
    bind('w-size', 'size');
    bind('w-url', 'url');
    $('w-url-media')?.addEventListener('click', () => {
      window.EmbroideryMedia?.open({
        value: s.url || '',
        title: 'Choose Image',
        onSelect: (item) => {
          pushHistory('Changed Image');
          s.url = item.url;
          if (item.alt && !s.caption) s.alt = item.alt;
          renderCanvas();
          renderWidgetInspector(w);
        }
      });
    });
    bind('w-caption', 'caption');
    bind('w-div-style', 'style');
    bind('w-address', 'address');
    bindIconPickerField('w-icon-cls', (cls) => {
      pushHistory('Changed Icon');
      s.icon = cls;
      renderCanvas();
      renderWidgetInspector(w);
    });
    bind('w-img-url', 'image');
    $('w-img-media')?.addEventListener('click', () => {
      window.EmbroideryMedia?.open({
        value: s.image || '',
        title: 'Choose Box Image',
        onSelect: (item) => {
          pushHistory('Changed Box Image');
          s.image = item.url;
          renderCanvas();
          renderWidgetInspector(w);
        }
      });
    });
    bind('w-box-title', 'title_text');
    bind('w-box-desc', 'description_text');
    bind('w-end', 'ending_number', Number);
    bind('w-prefix', 'prefix');
    bind('w-suffix', 'suffix');
    bind('w-ctitle', 'title');
    bind('w-ptitle', 'title');
    bind('w-pinner', 'inner_text');
    bind('w-tcontent', 'content');
    bind('w-tname', 'name');
    bind('w-tjob', 'job');
    bind('w-atype', 'alert_type');
    bind('w-atitle', 'alert_title');
    bind('w-adesc', 'alert_description');
    bind('w-aud-title', 'title');
    bind('w-html', 'html');
    bind('w-anchor', 'anchor');
    bind('w-shortcode', 'shortcode');
    bind('w-font', 'font_family');
    bind('w-font-weight', 'font_weight');
    bind('w-anim', 'animation');
    $('w-hide-desktop')?.addEventListener('change', (e) => { s.hide_desktop = e.target.checked; renderCanvas(); });
    $('w-hide-tablet')?.addEventListener('change', (e) => { s.hide_tablet = e.target.checked; renderCanvas(); });
    $('w-hide-mobile')?.addEventListener('change', (e) => { s.hide_mobile = e.target.checked; renderCanvas(); });
    $('w-copy-style-btn')?.addEventListener('click', () => { copyWidgetStyle(w); renderWidgetInspector(w); });
    $('w-paste-style-btn')?.addEventListener('click', () => { pasteWidgetStyle(w); });

    bindAlignField('w-align', (v) => { s.align = v; renderCanvas(); });
    bindColorField('w-title-color', (v) => { s.title_color = v; renderCanvas(); });
    bindColorField('w-text-color', (v) => { s.text_color = v; renderCanvas(); });
    bindColorField('w-bg-color', (v) => { s.background_color = v; renderCanvas(); });
    bindColorField('w-primary-color', (v) => { s.primary_color = v; renderCanvas(); });
    bindColorField('w-num-color', (v) => { s.number_color = v; renderCanvas(); });
    bindColorField('w-bar-color', (v) => { s.bar_color = v; renderCanvas(); });
    bindColorField('w-icon-color', (v) => { s.icon_color = v; renderCanvas(); });
    bindColorField('w-color', (v) => { s.color = v; renderCanvas(); });
    bindColorField('w-accent-color', (v) => { s.accent_color = v; renderCanvas(); });

    bindRangeField('w-div-weight', (v) => { s.weight = v; renderCanvas(); }, 'px');
    bindRangeField('w-div-width', (v) => { s.width = v; renderCanvas(); }, '%');
    bindRangeField('w-div-gap', (v) => { s.gap = v; renderCanvas(); }, 'px');
    bindRangeField('w-space', (v) => { s.space = v; renderCanvas(); }, 'px');
    bindRangeField('w-zoom', (v) => { s.zoom = v; renderCanvas(); }, '');
    bindRangeField('w-height', (v) => { s.height = v; renderCanvas(); }, 'px');
    bindRangeField('w-pct', (v) => { s.percent = v; renderCanvas(); }, '%');
    bindRangeField('w-font-size', (v) => {
      const dev = state.device || 'desktop';
      if (dev === 'desktop') {
        s.font_size = v;
      } else {
        if (!s.responsive) s.responsive = {};
        if (!s.responsive[dev]) s.responsive[dev] = {};
        s.responsive[dev].font_size = v;
      }
      renderCanvas();
    }, 'px');
    bindRangeField('w-icon-size', (v) => { s.size = v; renderCanvas(); }, 'px');
    bindRangeField('w-img-width', (v) => { s.width = v; renderCanvas(); }, '%');
    bindRangeField('w-radius', (v) => { s.border_radius = v; renderCanvas(); }, 'px');

    // Repeater bindings
    els.panelContent.querySelectorAll('[data-list-text]').forEach(inp => {
      inp.addEventListener('input', () => { s.items[Number(inp.dataset.listText)].text = inp.value; renderCanvas(); });
    });
    els.panelContent.querySelectorAll('[data-del-list-item]').forEach(b => {
      b.addEventListener('click', () => { s.items.splice(Number(b.dataset.delListItem), 1); renderCanvas(); renderWidgetInspector(w); });
    });
    $('w-add-list-item')?.addEventListener('click', () => { s.items.push({ text: 'New list item', icon: 'fa fa-check' }); renderCanvas(); renderWidgetInspector(w); });

    els.panelContent.querySelectorAll('[data-tab-title]').forEach(inp => {
      inp.addEventListener('input', () => { s.tabs[Number(inp.dataset.tabTitle)].tab_title = inp.value; renderCanvas(); });
    });
    els.panelContent.querySelectorAll('[data-tab-content]').forEach(inp => {
      inp.addEventListener('input', () => { s.tabs[Number(inp.dataset.tabContent)].tab_content = inp.value; renderCanvas(); });
    });
    els.panelContent.querySelectorAll('[data-del-tab]').forEach(b => {
      b.addEventListener('click', () => { s.tabs.splice(Number(b.dataset.delTab), 1); renderCanvas(); renderWidgetInspector(w); });
    });
    $('w-add-tab')?.addEventListener('click', () => { s.tabs.push({ tab_title: `Tab ${s.tabs.length + 1}`, tab_content: 'Tab content goes here.' }); renderCanvas(); renderWidgetInspector(w); });

    els.panelContent.querySelectorAll('[data-acc-title]').forEach(inp => {
      inp.addEventListener('input', () => { s.items[Number(inp.dataset.accTitle)].title = inp.value; renderCanvas(); });
    });
    els.panelContent.querySelectorAll('[data-acc-content]').forEach(inp => {
      inp.addEventListener('input', () => { s.items[Number(inp.dataset.accContent)].content = inp.value; renderCanvas(); });
    });
    els.panelContent.querySelectorAll('[data-del-acc]').forEach(b => {
      b.addEventListener('click', () => { s.items.splice(Number(b.dataset.delAcc), 1); renderCanvas(); renderWidgetInspector(w); });
    });
    $('w-add-acc')?.addEventListener('click', () => { s.items.push({ title: `Item #${s.items.length + 1}`, content: 'Item content goes here.' }); renderCanvas(); renderWidgetInspector(w); });

    // Banner Slider quick inspector & Studio launcher
    $('w-open-banner-builder')?.addEventListener('click', () => {
      if (!window.EmbroideryBannerSliderBuilder) return;
      window.EmbroideryBannerSliderBuilder.open({
        settings: w.settings,
        onSave: (nextSettings) => {
          pushHistory('Updated Banner Slider');
          w.settings = nextSettings;
          renderCanvas();
          renderWidgetInspector(w);
          showToast('Banner Slider updated');
        }
      });
    });
    $('w-bs-preset')?.addEventListener('change', (e) => {
      const BS = window.EmbroideryBannerSlider;
      const preset = BS?.PRESETS?.[e.target.value];
      if (!preset) return;
      pushHistory('Applied Slider Preset');
      w.settings = { ...BS.normalizeSettings(w.settings), ...preset.config, preset: e.target.value };
      renderCanvas();
      renderWidgetInspector(w);
    });
    $('w-bs-mode')?.addEventListener('change', (e) => { s.display_mode = e.target.value; renderCanvas(); });
    $('w-bs-style')?.addEventListener('change', (e) => { s.slide_style = e.target.value; renderCanvas(); });
    $('w-bs-trans')?.addEventListener('change', (e) => { s.transition = e.target.value; renderCanvas(); });
    bindRangeField('w-bs-height', (v) => { s.height = v; renderCanvas(); }, 'px');
    $('w-bs-autoplay')?.addEventListener('change', (e) => { s.autoplay = e.target.checked; renderCanvas(); });

    $('w-dup-btn')?.addEventListener('click', () => duplicateWidget(state.selected.sectionId, state.selected.columnId, w.id));
    $('w-del-btn')?.addEventListener('click', () => deleteWidget(state.selected.sectionId, state.selected.columnId, w.id));
  }

  // ---------- Template Library Modal ----------

  async function openModal(tab = 'remote') {
    state.modalTab = tab;
    els.modalBackdrop.classList.remove('emb-hidden');
    await loadTemplates();
    renderModal();
  }

  function openPreviewModal() {
    if (!state.currentPage) return;
    els.modalBackdrop.classList.remove('emb-hidden');
    els.modalTabs.innerHTML = `<div class="emb-modal-tab active">Live Preview — ${escapeHtml(state.currentPage.title)}</div>`;
    els.modalBody.innerHTML = `<iframe src="/preview/${encodeURIComponent(state.currentPage.id)}" title="Live Page Preview" style="width:100%;height:70vh;border:1px solid #d5dadf;background:#fff;border-radius:3px;"></iframe>`;
  }

  function closeModal() {
    els.modalBackdrop.classList.add('emb-hidden');
  }

  function renderModal() {
    els.modalTabs.innerHTML = `
      <div class="emb-modal-tab ${state.modalTab === 'remote' ? 'active' : ''}" data-mtab="remote">Predesigned Templates</div>
      <div class="emb-modal-tab ${state.modalTab === 'local' ? 'active' : ''}" data-mtab="local">My Templates</div>
      <div class="emb-modal-tab ${state.modalTab === 'save' ? 'active' : ''}" data-mtab="save">Save Template</div>
    `;
    els.modalTabs.querySelectorAll('[data-mtab]').forEach(tab => {
      tab.addEventListener('click', () => { state.modalTab = tab.dataset.mtab; renderModal(); });
    });

    if (state.modalTab === 'save') {
      els.modalBody.innerHTML = `<div style="max-width:460px;margin:30px auto;background:#fff;padding:28px;border-radius:3px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,0.06);">
        <div style="font-size:40px;color:#B7084E;margin-bottom:10px;"><i class="eicon-library-save"></i></div>
        <h3 style="margin:0 0 8px;color:#495157;">Save Your Page to Library</h3>
        <p style="font-size:13px;color:#818a91;margin:0 0 18px;">Reuse your layout across any page in Embroidery.</p>
        <input id="save-tpl-name" class="emb-control-input" placeholder="Enter Template Name" style="margin-bottom:12px;padding:10px;" />
        <button type="button" id="btn-confirm-save-tpl" class="emb-btn-sm success" style="padding:10px 20px;font-size:12px;">Save Template</button>
      </div>`;
      $('btn-confirm-save-tpl').addEventListener('click', async () => {
        const title = $('save-tpl-name').value.trim();
        if (!title) return showToast('Please enter a template name');
        await api('/api/templates', {
          method: 'POST',
          body: JSON.stringify({ title, type: 'page', elements: state.currentPage.elements })
        });
        await loadTemplates();
        state.modalTab = 'local';
        renderModal();
        showToast('Template saved to My Templates');
      });
      return;
    }

    const list = state.templates.filter(t => t.source === state.modalTab);
    if (state.modalTab === 'local') {
      els.modalBody.innerHTML = list.length
        ? list.map(t => `<div class="emb-local-tpl-row">
            <div>
              <div class="emb-tpl-title">${escapeHtml(t.title)}</div>
              <div class="emb-tpl-meta">${escapeHtml(t.type)} &middot; ${escapeHtml(t.date)}</div>
            </div>
            <div style="display:flex;gap:6px;">
              <button type="button" class="emb-btn-sm success" data-insert-tpl="${escapeHtml(t.id)}"><i class="eicon-file-download"></i> Insert</button>
              <button type="button" class="emb-btn-sm" data-export-tpl="${escapeHtml(t.id)}"><i class="fa fa-download"></i> JSON</button>
              <button type="button" class="emb-btn-sm danger" data-del-tpl="${escapeHtml(t.id)}"><i class="fa fa-trash"></i></button>
            </div>
          </div>`).join('')
        : `<div style="text-align:center;padding:48px;color:#818a91;"><i class="eicon-nerd" style="font-size:48px;display:block;margin-bottom:10px;"></i>No saved templates yet. Use "Save Template" or import a JSON file.</div>`;
    } else {
      els.modalBody.innerHTML = `<div class="emb-tpl-grid">
        ${list.map(t => `<div class="emb-tpl-card">
          <div class="emb-tpl-preview">
            <div style="font-size:15px;font-weight:700;margin-bottom:6px;">${escapeHtml(t.title)}</div>
            <div style="font-size:11px;opacity:0.88;">${escapeHtml(t.description || '')}</div>
          </div>
          <div class="emb-tpl-footer">
            <div>
              <div class="emb-tpl-title">${escapeHtml(t.title)}</div>
              <div class="emb-tpl-meta">${escapeHtml(t.type)}</div>
            </div>
            <button type="button" class="emb-btn-sm success" data-insert-tpl="${escapeHtml(t.id)}"><i class="eicon-file-download"></i> Insert</button>
          </div>
        </div>`).join('')}
      </div>`;
    }

    els.modalBody.querySelectorAll('[data-insert-tpl]').forEach(btn => {
      btn.addEventListener('click', () => {
        const tpl = state.templates.find(t => t.id === btn.dataset.insertTpl);
        if (!tpl) return;
        pushHistory(`Inserted Template: ${tpl.title}`);
        const newSections = clone(tpl.elements).map(sec => {
          sec.id = uid('sec');
          (sec.elements || []).forEach(c => {
            c.id = uid('col');
            (c.elements || []).forEach(w => { w.id = uid('w'); });
          });
          return sec;
        });
        state.currentPage.elements.push(...newSections);
        closeModal();
        renderCanvas();
        showToast(`Inserted "${tpl.title}"`);
      });
    });

    els.modalBody.querySelectorAll('[data-export-tpl]').forEach(btn => {
      btn.addEventListener('click', () => {
        const tpl = state.templates.find(t => t.id === btn.dataset.exportTpl);
        if (!tpl) return;
        const blob = new Blob([JSON.stringify({ title: tpl.title, type: tpl.type, elements: tpl.elements }, null, 2)], { type: 'application/json' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `${tpl.title.toLowerCase().replace(/[^a-z0-9]+/g, '-') || 'template'}.json`;
        a.click();
        URL.revokeObjectURL(a.href);
      });
    });

    els.modalBody.querySelectorAll('[data-del-tpl]').forEach(btn => {
      btn.addEventListener('click', async () => {
        await api(`/api/templates/${encodeURIComponent(btn.dataset.delTpl)}`, { method: 'DELETE' });
        await loadTemplates();
        renderModal();
        showToast('Template deleted');
      });
    });
  }

  // ---------- Persistence & Export ----------

  async function savePage(status) {
    if (!state.currentPage) return;
    const btnLabel = $('embroidery-panel-saver-button-publish-label');
    if (btnLabel) btnLabel.textContent = 'Saving...';
    try {
      const customFonts = window.EmbroideryIcons?.getCustomStylesheetUrls?.() || [];
      if (customFonts.length) {
        state.currentPage.settings = { ...(state.currentPage.settings || {}), icon_fonts: customFonts };
      }
      const updated = await api(`/api/pages/${encodeURIComponent(state.currentPage.id)}`, {
        method: 'PUT',
        body: JSON.stringify({
          title: state.currentPage.title,
          status: status || state.currentPage.status,
          settings: state.currentPage.settings,
          elements: state.currentPage.elements,
          createRevision: true
        })
      });
      state.currentPage = updated;
      await Promise.all([loadPagesList(), loadRevisions(updated.id)]);
      showToast(status === 'draft' ? 'Draft saved' : 'Page published');
    } catch (err) {
      showToast(`Save failed: ${err.message}`);
    } finally {
      if (btnLabel) btnLabel.textContent = 'Publish';
    }
  }

  function triggerExportHtml() {
    if (!state.currentPage) return;
    const a = document.createElement('a');
    a.href = `/api/export/${encodeURIComponent(state.currentPage.id)}`;
    a.click();
    showToast('Exporting clean HTML...');
  }

  async function loadPagesList() {
    state.pages = await api('/api/pages');
  }

  async function loadTemplates() {
    state.templates = await api('/api/templates');
  }

  async function loadRevisions(pageId) {
    state.revisions = await api(`/api/pages/${encodeURIComponent(pageId)}/revisions`);
  }

  async function openPage(pageId) {
    state.currentPage = await api(`/api/pages/${encodeURIComponent(pageId)}`);
    state.selected = null;
    state.undoStack = [];
    state.redoStack = [];
    state.historyLog = [];
    state.panelMode = 'elements';
    await loadRevisions(pageId);
    renderCanvas();
    renderPanel();
  }

  // ---------- Wire Shell Controls ----------

  function bindShellEvents() {
    $('embroidery-panel-header-menu-button').addEventListener('click', () => {
      state.panelMode = state.panelMode === 'menu' ? 'elements' : 'menu';
      renderPanel();
    });
    $('embroidery-panel-header-add-button').addEventListener('click', () => {
      state.panelMode = 'elements';
      state.selected = null;
      renderCanvas();
      renderPanel();
    });
    $('embroidery-mode-switcher-preview').addEventListener('click', () => {
      const hidden = document.body.classList.toggle('embroidery-panel-hidden');
      const icon = $('embroidery-mode-switcher-preview').querySelector('i');
      icon.className = hidden ? 'fa fa-caret-right' : 'fa fa-caret-left';
    });

    $('embroidery-panel-footer-settings').addEventListener('click', () => {
      state.panelMode = state.panelMode === 'settings' ? 'elements' : 'settings';
      renderPanel();
    });
    $('embroidery-panel-footer-navigator')?.addEventListener('click', () => {
      state.panelMode = state.panelMode === 'navigator' ? 'elements' : 'navigator';
      renderPanel();
    });
    $('embroidery-panel-footer-history').addEventListener('click', async () => {
      if (state.currentPage) await loadRevisions(state.currentPage.id);
      state.panelMode = state.panelMode === 'history' ? 'elements' : 'history';
      renderPanel();
    });
    $('embroidery-panel-saver-button-preview').addEventListener('click', async () => {
      await savePage(state.currentPage.status);
      openPreviewModal();
    });
    $('embroidery-panel-saver-button-publish').addEventListener('click', () => savePage('publish'));

    const respSub = $('responsive-submenu');
    const saveSub = $('save-options-submenu');

    $('embroidery-panel-footer-responsive').addEventListener('click', (e) => {
      e.stopPropagation();
      saveSub.classList.remove('open');
      respSub.classList.toggle('open');
    });
    respSub.querySelectorAll('[data-device-mode]').forEach(item => {
      item.addEventListener('click', (e) => {
        e.stopPropagation();
        const mode = item.dataset.deviceMode;
        state.device = mode;
        els.previewWrapper.className = `embroidery-device-${mode}`;
        $('responsive-active-icon').className = `eicon-device-${mode}`;
        respSub.querySelectorAll('[data-device-mode]').forEach(i => i.classList.toggle('active', i.dataset.deviceMode === mode));
        respSub.classList.remove('open');
        renderCanvas();
        if (state.panelMode === 'inspector') renderPanel();
      });
    });

    $('embroidery-panel-saver-button-save-options').addEventListener('click', (e) => {
      e.stopPropagation();
      respSub.classList.remove('open');
      saveSub.classList.toggle('open');
    });
    $('menu-save-draft').addEventListener('click', () => { saveSub.classList.remove('open'); savePage('draft'); });
    $('menu-save-template').addEventListener('click', () => { saveSub.classList.remove('open'); openModal('save'); });
    $('menu-export-html').addEventListener('click', () => { saveSub.classList.remove('open'); triggerExportHtml(); });

    document.addEventListener('click', () => {
      respSub.classList.remove('open');
      saveSub.classList.remove('open');
    });

    // Modal controls
    $('emb-modal-close-btn').addEventListener('click', closeModal);
    $('emb-modal-save-btn').addEventListener('click', () => { state.modalTab = 'save'; renderModal(); });
    $('emb-modal-import-btn').addEventListener('click', () => $('emb-import-file-input').click());
    els.modalBackdrop.addEventListener('click', (e) => { if (e.target === els.modalBackdrop) closeModal(); });

    $('emb-import-file-input').addEventListener('change', async (e) => {
      const file = e.target.files?.[0];
      if (!file) return;
      try {
        const text = await file.text();
        const parsed = JSON.parse(text);
        await api('/api/templates/import', { method: 'POST', body: JSON.stringify(parsed) });
        await loadTemplates();
        state.modalTab = 'local';
        renderModal();
        showToast('Template imported');
      } catch (err) {
        showToast(`Import failed: ${err.message}`);
      } finally {
        e.target.value = '';
      }
    });

    // Keyboard shortcuts (Ctrl+Z / Ctrl+Y / Ctrl+S)
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && !e.shiftKey && e.key.toLowerCase() === 'z') {
        if (document.activeElement?.isContentEditable || document.activeElement?.tagName === 'INPUT' || document.activeElement?.tagName === 'TEXTAREA') return;
        e.preventDefault();
        undo();
      } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
        if (document.activeElement?.isContentEditable || document.activeElement?.tagName === 'INPUT' || document.activeElement?.tagName === 'TEXTAREA') return;
        e.preventDefault();
        redo();
      } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        savePage('draft');
      }
    });
  }

  async function init() {
    els.panelTitle = $('embroidery-panel-header-title');
    els.panelContent = $('embroidery-panel-content-wrapper');
    els.previewWrapper = $('embroidery-preview-responsive-wrapper');
    els.canvasScroll = $('embroidery-canvas-scroll');
    els.canvasInner = $('embroidery-canvas-inner');
    els.addSectionHost = $('embroidery-add-section-host');
    els.modalBackdrop = $('embroidery-modal-backdrop');
    els.modalTabs = $('emb-modal-tabs');
    els.modalBody = $('embroidery-modal-body');
    els.toast = $('embroidery-toast');

    bindShellEvents();
    if (window.EmbroideryIcons?.setPickerHandler) {
      window.EmbroideryIcons.setPickerHandler(openIconPicker);
    }

    const [config] = await Promise.all([api('/api/config'), loadPagesList(), loadTemplates()]);
    state.config = config;
    state.schemes = config.schemes;
    state.siteChrome = config.siteChrome || {
      header: JSON.parse(JSON.stringify(window.EmbroiderySiteChrome?.DEFAULT_HEADER || {})),
      footer: JSON.parse(JSON.stringify(window.EmbroiderySiteChrome?.DEFAULT_FOOTER || {}))
    };
    const initialPage = (window.__BUILDER_INITIAL_PAGE__
      || new URLSearchParams(window.location.search).get('page')
      || 'home');
    try {
      await openPage(initialPage);
    } catch (e) {
      await openPage('home');
    }
  }

  // ---------- Icon Picker Control & Professional Modal ----------

  function iconPickerFieldHtml(id, label, value) {
    const cls = String(value || 'fa fa-star').trim();
    const meta = window.EmbroideryIcons?.findIcon(cls);
    const displayName = meta ? meta.label : 'Custom Icon';
    const libBadge = meta ? meta.libraryLabel : 'Custom';
    return `<div class="emb-control-field">
      <label class="emb-control-label"><span>${escapeHtml(label)}</span><span style="font-size:10px;color:#a4afb7;">${escapeHtml(libBadge)}</span></label>
      <div class="emb-icon-picker-card">
        <div class="emb-icon-picker-preview" id="${id}-preview" title="Open Icon Library">
          <i class="${escapeHtml(cls)}"></i>
        </div>
        <div class="emb-icon-picker-meta">
          <div class="emb-icon-picker-name">${escapeHtml(displayName)}</div>
          <div class="emb-icon-picker-class">${escapeHtml(cls)}</div>
          <div class="emb-icon-picker-actions">
            <button type="button" class="emb-btn-sm accent" id="${id}-open"><i class="fa fa-th"></i> Choose Icon</button>
            <button type="button" class="emb-btn-sm" id="${id}-clear" title="Clear Icon"><i class="fa fa-times"></i></button>
          </div>
        </div>
      </div>
      <input id="${id}" class="emb-control-input" style="margin-top:6px;font-family:monospace;font-size:11px;" value="${escapeHtml(cls)}" placeholder="e.g. fa fa-bolt or eicon-star" />
    </div>`;
  }

  function bindIconPickerField(id, onSelect) {
    const input = $(id);
    if (!input) return;
    const open = () => {
      if (!window.EmbroideryIcons) return;
      window.EmbroideryIcons.openPicker({
        value: input.value.trim(),
        onSelect: (cls) => {
          input.value = cls;
          onSelect(cls);
        }
      });
    };
    $(`${id}-open`)?.addEventListener('click', open);
    $(`${id}-preview`)?.addEventListener('click', open);
    $(`${id}-clear`)?.addEventListener('click', () => {
      input.value = '';
      onSelect('');
    });
    input.addEventListener('change', () => onSelect(input.value.trim()));
  }

  function openIconPicker({ value = '', onSelect, title = 'Icon Library' } = {}) {
    const apiRef = window.EmbroideryIcons;
    if (!apiRef) return;

    const existing = $('emb-icon-modal-backdrop');
    if (existing) existing.remove();

    let activeLib = 'all';
    let activeCat = 'all';
    let search = '';
    let selectedCls = String(value || '').trim();
    let mode = 'browse'; // 'browse' | 'register'

    const backdrop = document.createElement('div');
    backdrop.id = 'emb-icon-modal-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    document.body.appendChild(backdrop);

    const close = () => {
      window.removeEventListener('embroidery:icons:registered', onRegistryChange);
      document.removeEventListener('keydown', onKeyDown);
      backdrop.remove();
    };

    const onKeyDown = (e) => {
      if (e.key === 'Escape') close();
    };
    const onRegistryChange = () => render();
    window.addEventListener('embroidery:icons:registered', onRegistryChange);
    document.addEventListener('keydown', onKeyDown);

    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) close();
    });

    const apiSnippet = `// Register a custom icon font library via JS API
window.EmbroideryIcons.registerLibrary('bootstrap-icons', {
  label: 'Bootstrap Icons',
  prefix: 'bi',
  url: 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
  icons: [
    { name: 'bi-alarm', label: 'Alarm', category: 'Interface' },
    { name: 'bi-rocket-takeoff', label: 'Rocket', category: 'General' },
    { name: 'bi-lightning-charge', label: 'Lightning', category: 'General' }
  ]
});

// Or append icons to an existing library:
window.EmbroideryIcons.registerIcons('fa', [
  { name: 'fa-snowflake-o', label: 'Snowflake', category: 'Interface' }
]);`;

    function render() {
      const libs = apiRef.getLibraries();
      const totalCount = apiRef.getAllIcons().length;
      const cats = apiRef.getCategories(activeLib);
      const icons = apiRef.getAllIcons({ library: activeLib, category: activeCat, query: search });
      const recent = apiRef.getRecentIcons();
      const selMeta = apiRef.findIcon(selectedCls);

      backdrop.innerHTML = `<div id="emb-icon-modal">
        <div class="emb-ip-header">
          <div class="emb-ip-title">
            <span class="emb-modal-logo-badge"><i class="eicon-favorite"></i></span>
            <span>${escapeHtml(title)}</span>
          </div>
          <div style="display:flex;align-items:center;gap:8px;">
            <button type="button" class="emb-btn-sm ${mode === 'register' ? 'accent' : ''}" id="ip-toggle-register">
              <i class="fa fa-plug"></i> ${mode === 'register' ? 'Back to Icons' : 'Register Font / API'}
            </button>
            <button type="button" class="emb-icon-btn" id="ip-close" title="Close"><i class="eicon-close"></i></button>
          </div>
        </div>
        <div class="emb-ip-body">
          <aside class="emb-ip-sidebar">
            <div class="emb-ip-side-heading">Libraries</div>
            <button type="button" class="emb-ip-side-item ${activeLib === 'all' && mode === 'browse' ? 'active' : ''}" data-ip-lib="all">
              <span>All Libraries</span><span class="emb-ip-count">${totalCount}</span>
            </button>
            ${libs.map(lib => `<button type="button" class="emb-ip-side-item ${activeLib === lib.id && mode === 'browse' ? 'active' : ''}" data-ip-lib="${escapeHtml(lib.id)}">
              <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escapeHtml(lib.label)}</span>
              <span class="emb-ip-count">${lib.icons.length}</span>
            </button>`).join('')}
            <div class="emb-ip-side-heading" style="margin-top:10px;">Categories</div>
            <button type="button" class="emb-ip-side-item ${activeCat === 'all' ? 'active' : ''}" data-ip-cat="all">
              <span>All Categories</span>
            </button>
            ${cats.map(cat => `<button type="button" class="emb-ip-side-item ${activeCat === cat ? 'active' : ''}" data-ip-cat="${escapeHtml(cat)}">
              <span>${escapeHtml(cat)}</span>
            </button>`).join('')}
          </aside>
          <div class="emb-ip-main">
            ${mode === 'browse' ? `
              <div class="emb-ip-toolbar">
                <div class="emb-ip-search">
                  <i class="fa fa-search"></i>
                  <input type="search" id="ip-search" placeholder="Search icons by name or class..." value="${escapeHtml(search)}" />
                </div>
                <span style="font-size:11px;color:#818a91;white-space:nowrap;">${icons.length} icon(s)</span>
              </div>
              ${recent.length && !search ? `<div class="emb-ip-recent">
                <span class="emb-ip-recent-label">Recent:</span>
                ${recent.map(cls => `<button type="button" class="emb-ip-recent-btn ${selectedCls === cls ? 'active' : ''}" data-ip-pick="${escapeHtml(cls)}" title="${escapeHtml(cls)}"><i class="${escapeHtml(cls)}"></i></button>`).join('')}
              </div>` : ''}
              <div class="emb-ip-grid-wrap">
                ${icons.length
                  ? `<div class="emb-ip-grid">
                      ${icons.map(icon => `<button type="button" class="emb-ip-tile ${selectedCls === icon.className ? 'active' : ''}" data-ip-pick="${escapeHtml(icon.className)}" title="${escapeHtml(icon.className)}">
                        <i class="${escapeHtml(icon.className)}"></i>
                        <span>${escapeHtml(icon.label)}</span>
                      </button>`).join('')}
                    </div>`
                  : `<div style="text-align:center;padding:48px 20px;color:#818a91;">
                      <i class="eicon-nerd" style="font-size:44px;display:block;margin-bottom:8px;"></i>
                      No icons match "<strong>${escapeHtml(search)}</strong>".
                    </div>`}
              </div>
            ` : `
              <div class="emb-ip-grid-wrap">
                <div class="emb-ip-register-panel">
                  <h3 style="margin:0 0 6px;font-size:15px;color:#495157;">Register Custom Icon Font</h3>
                  <p style="margin:0 0 14px;font-size:12px;color:#6d7882;">Add an external icon font stylesheet (e.g. Bootstrap Icons, Remix Icon, Line Awesome) and list its classes — it registers directly through <code>window.EmbroideryIcons.registerLibrary()</code>.</p>
                  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div class="emb-control-field">
                      <label class="emb-control-label">Library ID</label>
                      <input id="ip-reg-id" class="emb-control-input" placeholder="e.g. bootstrap-icons" />
                    </div>
                    <div class="emb-control-field">
                      <label class="emb-control-label">Display Label</label>
                      <input id="ip-reg-label" class="emb-control-input" placeholder="e.g. Bootstrap Icons" />
                    </div>
                    <div class="emb-control-field">
                      <label class="emb-control-label">Class Prefix (optional)</label>
                      <input id="ip-reg-prefix" class="emb-control-input" placeholder="e.g. bi" />
                    </div>
                    <div class="emb-control-field">
                      <label class="emb-control-label">Stylesheet CSS URL</label>
                      <input id="ip-reg-url" class="emb-control-input" placeholder="https://cdn.jsdelivr.net/.../icons.min.css" />
                    </div>
                  </div>
                  <div class="emb-control-field">
                    <label class="emb-control-label">Icon Classes (comma or newline separated)</label>
                    <textarea id="ip-reg-icons" class="emb-control-textarea" style="min-height:80px;font-family:monospace;" placeholder="bi-alarm, bi-rocket-takeoff, bi-lightning-charge"></textarea>
                  </div>
                  <div style="display:flex;gap:8px;align-items:center;">
                    <button type="button" class="emb-btn-sm success" id="ip-reg-submit"><i class="fa fa-plus"></i> Register Library</button>
                    <button type="button" class="emb-btn-sm" id="ip-reg-copy-api"><i class="fa fa-copy"></i> Copy JS API Snippet</button>
                  </div>
                  <div style="margin-top:16px;">
                    <label class="emb-control-label">JavaScript Registration API</label>
                    <pre class="emb-ip-code">${escapeHtml(apiSnippet)}</pre>
                  </div>
                </div>
              </div>
            `}
          </div>
        </div>
        <div class="emb-ip-footer">
          <div class="emb-ip-selected-info">
            <div class="emb-ip-selected-badge"><i class="${escapeHtml(selectedCls || 'fa fa-question')}"></i></div>
            <div>
              <div style="font-size:12px;font-weight:600;color:#495157;">${escapeHtml(selMeta ? selMeta.label : (selectedCls || 'No icon selected'))}</div>
              <div style="font-size:10px;color:#818a91;font-family:monospace;">${escapeHtml(selectedCls || '—')}</div>
            </div>
          </div>
          <div style="display:flex;gap:8px;">
            <button type="button" class="emb-btn-sm" id="ip-cancel">Cancel</button>
            <button type="button" class="emb-btn-sm success" id="ip-insert" ${selectedCls ? '' : 'disabled'}><i class="fa fa-check"></i> Insert Icon</button>
          </div>
        </div>
      </div>`;

      $('ip-close').addEventListener('click', close);
      $('ip-cancel').addEventListener('click', close);
      $('ip-toggle-register').addEventListener('click', () => {
        mode = mode === 'register' ? 'browse' : 'register';
        render();
      });

      backdrop.querySelectorAll('[data-ip-lib]').forEach(btn => {
        btn.addEventListener('click', () => {
          mode = 'browse';
          activeLib = btn.dataset.ipLib;
          activeCat = 'all';
          render();
        });
      });

      backdrop.querySelectorAll('[data-ip-cat]').forEach(btn => {
        btn.addEventListener('click', () => {
          mode = 'browse';
          activeCat = btn.dataset.ipCat;
          render();
        });
      });

      const searchEl = $('ip-search');
      if (searchEl) {
        searchEl.addEventListener('input', () => {
          search = searchEl.value;
          const pos = searchEl.selectionStart;
          render();
          const next = $('ip-search');
          if (next) {
            next.focus();
            next.setSelectionRange(pos, pos);
          }
        });
      }

      backdrop.querySelectorAll('[data-ip-pick]').forEach(btn => {
        btn.addEventListener('click', () => {
          selectedCls = btn.dataset.ipPick;
          render();
        });
        btn.addEventListener('dblclick', () => {
          selectedCls = btn.dataset.ipPick;
          apiRef.addRecentIcon(selectedCls);
          if (typeof onSelect === 'function') onSelect(selectedCls);
          close();
        });
      });

      $('ip-insert')?.addEventListener('click', () => {
        if (!selectedCls) return;
        apiRef.addRecentIcon(selectedCls);
        if (typeof onSelect === 'function') onSelect(selectedCls);
        close();
      });

      $('ip-reg-copy-api')?.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(apiSnippet);
          showToast('JS API snippet copied');
        } catch {
          showToast('Could not copy automatically');
        }
      });

      $('ip-reg-submit')?.addEventListener('click', () => {
        const id = $('ip-reg-id').value.trim();
        const label = $('ip-reg-label').value.trim() || id;
        const prefix = $('ip-reg-prefix').value.trim();
        const url = $('ip-reg-url').value.trim();
        const rawIcons = $('ip-reg-icons').value
          .split(/[\n,]+/)
          .map(s => s.trim())
          .filter(Boolean);
        if (!id || !rawIcons.length) {
          showToast('Library ID and at least one icon class are required');
          return;
        }
        try {
          apiRef.registerLibrary(id, { label, prefix, url, icons: rawIcons });
          activeLib = id.toLowerCase().replace(/[^a-z0-9_-]/g, '');
          activeCat = 'all';
          mode = 'browse';
          showToast(`Registered "${label}" (${rawIcons.length} icons)`);
        } catch (err) {
          showToast(err.message);
        }
      });
    }

    render();
    setTimeout(() => $('ip-search')?.focus(), 40);
  }

  init().catch(err => {
    console.error('Failed to boot Embroidery editor:', err);
    document.body.textContent = `Failed to load Embroidery Page Builder: ${err.message}`;
  });
})();
