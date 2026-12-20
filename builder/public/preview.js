(function () {
  'use strict';

  const shapeCache = new Map();
  const widgetUiState = {};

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
    if (s.startsWith('/') || s.startsWith('#') || s.startsWith('https://') || s.startsWith('http://')) return s;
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

  function normalizeVideoEmbed(url) {
    const raw = String(url || '').trim();
    const ytMatch = raw.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{6,})/);
    if (ytMatch) return `https://www.youtube.com/embed/${ytMatch[1]}`;
    const vimeoMatch = raw.match(/vimeo\.com\/(\d+)/);
    if (vimeoMatch) return `https://player.vimeo.com/video/${vimeoMatch[1]}`;
    if (raw.startsWith('https://www.youtube.com/embed/') || raw.startsWith('https://player.vimeo.com/')) return raw;
    return 'https://www.youtube.com/embed/XHOmBV4js_E';
  }

  async function ensureShapeSvg(shapeName, color) {
    if (!shapeName || shapeName === 'none') return '';
    if (!shapeCache.has(shapeName)) {
      const res = await fetch(`/api/shapes/${encodeURIComponent(shapeName)}`);
      if (!res.ok) return '';
      shapeCache.set(shapeName, await res.text());
    }
    let svg = shapeCache.get(shapeName) || '';
    svg = svg.replace(/class="elementor-shape-fill"/g, `style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/class="embroidery-shape-fill"/g, `style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<path\b(?![^>]*style=)/g, `<path style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<polygon\b(?![^>]*style=)/g, `<polygon style="fill:${escapeHtml(color || '#ffffff')}"`);
    svg = svg.replace(/<svg\b/, '<svg preserveAspectRatio="none" ');
    return svg;
  }

  function renderWidget(w) {
    const s = w.settings || {};
    const anim = s.animation && s.animation !== 'none' ? `animated ${escapeHtml(s.animation)}` : '';
    switch (w.widgetType) {
      case 'heading': {
        const tag = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'].includes(s.header_size) ? s.header_size : 'h2';
        return `<${tag} class="${anim}" style="text-align:${escapeHtml(s.align || 'left')};color:${escapeHtml(s.title_color || '#495157')};font-family:'${escapeHtml(s.font_family || 'Roboto')}',sans-serif;font-size:${Number(s.font_size) || 28}px;font-weight:${escapeHtml(s.font_weight || '600')};margin:0 0 10px;line-height:1.25;">${escapeHtml(s.title)}</${tag}>`;
      }
      case 'text-editor':
        return `<div class="emb-richtext ${anim}" style="text-align:${escapeHtml(s.align || 'left')};color:${escapeHtml(s.text_color || '#6d7882')};font-size:${Number(s.font_size) || 15}px;line-height:${Number(s.line_height) || 1.65};margin-bottom:10px;">${sanitizeRichHtml(s.text)}</div>`;
      case 'image':
        return `<figure class="${anim}" style="text-align:${escapeHtml(s.align || 'center')};margin:0 0 10px;"><img src="${escapeHtml(safeUrl(s.url))}" alt="${escapeHtml(s.alt || '')}" style="max-width:100%;width:${Number(s.width) || 100}%;border-radius:${Number(s.border_radius) || 0}px;" loading="lazy" />${s.caption ? `<figcaption style="font-size:12px;color:#818a91;margin-top:6px;">${escapeHtml(s.caption)}</figcaption>` : ''}</figure>`;
      case 'video':
        return `<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:3px;background:#000;"><iframe src="${escapeHtml(normalizeVideoEmbed(s.url))}" title="Video" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen loading="lazy"></iframe></div>`;
      case 'button': {
        const pad = { sm: '8px 16px', md: '12px 24px', lg: '16px 34px' }[s.size] || '12px 24px';
        return `<div class="${anim}" style="text-align:${escapeHtml(s.align || 'left')};margin-bottom:10px;"><a href="${escapeHtml(safeUrl(s.link))}" style="display:inline-block;background:${escapeHtml(s.background_color || '#39b54a')};color:${escapeHtml(s.text_color || '#ffffff')};padding:${pad};border-radius:${Number(s.border_radius) || 3}px;text-decoration:none;font-weight:500;">${escapeHtml(s.text || 'Button')}</a></div>`;
      }
      case 'divider':
        return `<div style="padding:${Number(s.gap) || 15}px 0;text-align:${escapeHtml(s.align || 'center')};"><span style="display:inline-block;width:${Number(s.width) || 100}%;border-top:${Number(s.weight) || 1}px ${escapeHtml(s.style || 'solid')} ${escapeHtml(s.color || '#d5dadf')};"></span></div>`;
      case 'spacer':
        return `<div style="height:${Number(s.space) || 40}px;"></div>`;
      case 'google_maps':
        return `<iframe title="Map" loading="lazy" style="width:100%;height:${Number(s.height) || 240}px;border:0;border-radius:3px;" src="https://maps.google.com/maps?q=${encodeURIComponent(s.address || 'London Eye')}&t=m&z=${Number(s.zoom) || 12}&output=embed&iwloc=near"></iframe>`;
      case 'icon':
        return `<div style="text-align:${escapeHtml(s.align || 'center')};font-size:${Number(s.size) || 48}px;color:${escapeHtml(s.primary_color || '#B7084E')};"><i class="${escapeHtml(s.icon || 'fa fa-star')}"></i></div>`;
      case 'icon-box':
        return `<div style="text-align:${escapeHtml(s.align || 'center')};padding:8px;"><div style="font-size:36px;color:${escapeHtml(s.primary_color || '#B7084E')};margin-bottom:12px;"><i class="${escapeHtml(s.icon || 'fa fa-bolt')}"></i></div><h3 style="margin:0 0 8px;font-size:19px;color:${escapeHtml(s.title_color || '#495157')};">${escapeHtml(s.title_text)}</h3><p style="margin:0;font-size:14px;line-height:1.6;color:${escapeHtml(s.text_color || '#6d7882')};">${escapeHtml(s.description_text)}</p></div>`;
      case 'image-box':
        return `<div style="text-align:${escapeHtml(s.align || 'center')};"><img src="${escapeHtml(safeUrl(s.image))}" alt="${escapeHtml(s.title_text)}" style="max-width:100%;border-radius:3px;margin-bottom:12px;" /><h3 style="margin:0 0 8px;font-size:19px;color:${escapeHtml(s.title_color || '#495157')};">${escapeHtml(s.title_text)}</h3><p style="margin:0;font-size:14px;line-height:1.6;color:${escapeHtml(s.text_color || '#6d7882')};">${escapeHtml(s.description_text)}</p></div>`;
      case 'icon-list':
        return `<ul style="list-style:none;padding:0;margin:0;">${(s.items || []).map(it => `<li style="display:flex;align-items:center;gap:10px;margin-bottom:${Number(s.space_between) || 8}px;color:${escapeHtml(s.text_color || '#55595c')};font-size:15px;"><i class="${escapeHtml(it.icon || 'fa fa-check')}" style="color:${escapeHtml(s.icon_color || '#39b54a')};"></i><span>${escapeHtml(it.text)}</span></li>`).join('')}</ul>`;
      case 'counter':
        return `<div style="text-align:center;padding:12px;"><div style="font-size:52px;font-weight:700;color:${escapeHtml(s.number_color || '#B7084E')};line-height:1.1;">${escapeHtml(s.prefix || '')}${Number(s.ending_number) || 0}${escapeHtml(s.suffix || '')}</div><div style="font-size:15px;color:${escapeHtml(s.title_color || '#55595c')};margin-top:6px;">${escapeHtml(s.title || '')}</div></div>`;
      case 'progress': {
        const pct = Math.max(0, Math.min(100, Number(s.percent) || 0));
        return `<div style="margin-bottom:14px;"><div style="font-size:13px;font-weight:500;color:#495157;margin-bottom:6px;">${escapeHtml(s.title || '')}</div><div style="background:${escapeHtml(s.bar_bg_color || '#eceeef')};height:30px;border-radius:3px;overflow:hidden;"><div style="width:${pct}%;background:${escapeHtml(s.bar_color || '#39b54a')};color:#fff;height:100%;display:flex;align-items:center;justify-content:space-between;padding:0 12px;font-size:12px;"><span>${escapeHtml(s.inner_text || '')}</span><span>${pct}%</span></div></div></div>`;
      }
      case 'testimonial':
        return `<div style="text-align:${escapeHtml(s.align || 'center')};padding:12px;"><p style="font-style:italic;font-size:16px;line-height:1.65;color:#55595c;margin:0 0 16px;">"${escapeHtml(s.content || '')}"</p><div><strong>${escapeHtml(s.name || '')}</strong><div style="font-size:12px;color:#818a91;">${escapeHtml(s.job || '')}</div></div></div>`;
      case 'tabs': {
        const tabs = Array.isArray(s.tabs) && s.tabs.length ? s.tabs : [{ tab_title: 'Tab 1', tab_content: '' }];
        const activeIdx = Math.min(widgetUiState[w.id]?.tab || 0, tabs.length - 1);
        return `<div style="--emb-tab-accent:${escapeHtml(s.accent_color || '#B7084E')};"><div class="emb-tabs-headers">${tabs.map((t, i) => `<button type="button" class="emb-tabs-header-btn ${i === activeIdx ? 'active' : ''}" data-tab-idx="${i}" data-widget-id="${escapeHtml(w.id)}">${escapeHtml(t.tab_title)}</button>`).join('')}</div><div class="emb-tabs-panel">${escapeHtml(tabs[activeIdx].tab_content)}</div></div>`;
      }
      case 'accordion': {
        const items = Array.isArray(s.items) ? s.items : [];
        const openIdx = widgetUiState[w.id]?.acc ?? 0;
        return `<div>${items.map((it, i) => `<div class="emb-acc-item"><button type="button" class="emb-acc-title ${i === openIdx ? 'active' : ''}" style="color:${escapeHtml(s.accent_color || '#495157')};" data-acc-idx="${i}" data-widget-id="${escapeHtml(w.id)}"><span>${escapeHtml(it.title)}</span><i class="fa ${i === openIdx ? 'fa-minus' : 'fa-plus'}"></i></button>${i === openIdx ? `<div class="emb-acc-body">${escapeHtml(it.content)}</div>` : ''}</div>`).join('')}</div>`;
      }
      case 'toggle': {
        const items = Array.isArray(s.items) ? s.items : [];
        const openSet = widgetUiState[w.id]?.toggle || { 0: true };
        return `<div>${items.map((it, i) => `<div class="emb-acc-item"><button type="button" class="emb-acc-title ${openSet[i] ? 'active' : ''}" style="color:${escapeHtml(s.accent_color || '#495157')};" data-toggle-idx="${i}" data-widget-id="${escapeHtml(w.id)}"><span>${escapeHtml(it.title)}</span><i class="fa ${openSet[i] ? 'fa-caret-down' : 'fa-caret-right'}"></i></button>${openSet[i] ? `<div class="emb-acc-body">${escapeHtml(it.content)}</div>` : ''}</div>`).join('')}</div>`;
      }
      case 'social-icons': {
        const radius = s.shape === 'circle' ? '50%' : s.shape === 'square' ? '0px' : '4px';
        const box = (Number(s.size) || 18) + 18;
        return `<div style="text-align:${escapeHtml(s.align || 'center')};">${(s.items || []).map(it => `<a href="${escapeHtml(safeUrl(it.url))}" style="display:inline-flex;align-items:center;justify-content:center;width:${box}px;height:${box}px;margin:0 4px;background:${escapeHtml(it.color || '#495157')};color:#fff;border-radius:${radius};font-size:${Number(s.size) || 18}px;text-decoration:none;"><i class="${escapeHtml(it.icon || 'fa fa-share-alt')}"></i></a>`).join('')}</div>`;
      }
      case 'alert': {
        const map = { info: ['#d9edf7', '#bce8f1', '#31708f'], success: ['#dff0d8', '#d6e9c6', '#3c763d'], warning: ['#fcf8e3', '#faebcc', '#8a6d3b'], danger: ['#f2dede', '#ebccd1', '#a94442'] };
        const [bg, border, text] = map[s.alert_type] || map.info;
        return `<div style="padding:14px 18px;background:${bg};border-left:5px solid ${border};color:${text};border-radius:2px;"><div style="font-weight:700;margin-bottom:4px;">${escapeHtml(s.alert_title || '')}</div><div style="font-size:13px;">${escapeHtml(s.alert_description || '')}</div></div>`;
      }
      case 'html':
        return `<iframe sandbox="" title="Custom HTML" style="width:100%;min-height:80px;border:0;" srcdoc="${escapeHtml(s.html || '')}"></iframe>`;
      case 'menu-anchor':
        return `<div id="${escapeHtml(s.anchor || '')}"></div>`;
      case 'banner-slider':
        return window.EmbroideryBannerSlider
          ? window.EmbroideryBannerSlider.renderMarkup(s, { id: w.id })
          : `<div style="padding:16px;color:#6d7882;">Banner Slider</div>`;
      default:
        return '';
    }
  }

  let pageData = null;
  let siteChromeData = null;

  function render() {
    const root = document.getElementById('preview-root');
    if (!pageData) return;
    if (window.EmbroideryBannerSlider?.destroyAll) {
      window.EmbroideryBannerSlider.destroyAll(root);
    }
    document.body.style.background = pageData.settings?.page_background || '#fff';

    const effectiveHeader = pageData.settings?.header_override
      ? { ...(siteChromeData?.header || {}), ...pageData.settings.header_override }
      : (siteChromeData?.header || {});
    const effectiveFooter = pageData.settings?.footer_override
      ? { ...(siteChromeData?.footer || {}), ...pageData.settings.footer_override }
      : (siteChromeData?.footer || {});
    const showHeader = pageData.settings?.show_header !== false && effectiveHeader.enabled !== false;
    const showFooter = pageData.settings?.show_footer !== false && effectiveFooter.enabled !== false;
    const headerHtml = (showHeader && window.EmbroiderySiteChrome)
      ? window.EmbroiderySiteChrome.renderHeader(effectiveHeader) : '';
    const footerHtml = (showFooter && window.EmbroiderySiteChrome)
      ? window.EmbroiderySiteChrome.renderFooter(effectiveFooter) : '';

    const visClass = (st) => [
      st?.hide_desktop ? 'emb-hide-desktop' : '',
      st?.hide_tablet ? 'emb-hide-tablet' : '',
      st?.hide_mobile ? 'emb-hide-mobile' : ''
    ].filter(Boolean).join(' ');

    const respRules = [];
    const sectionsHtml = (pageData.elements || []).map(sec => {
      if (sec.settings?.hidden) return '';
      const s = sec.settings || {};
      const bg = s.background_gradient
        ? `background:linear-gradient(135deg, ${escapeHtml(s.background_color || '#495157')} 0%, ${escapeHtml(s.background_gradient)} 100%);`
        : `background:${escapeHtml(s.background_color || 'transparent')};`;
      const pad = `padding:${Number(s.padding_top) ?? 40}px ${Number(s.padding_right) ?? 24}px ${Number(s.padding_bottom) ?? 40}px ${Number(s.padding_left) ?? 24}px;`;
      if (s.responsive?.tablet && Object.keys(s.responsive.tablet).length) {
        const rt = s.responsive.tablet;
        respRules.push(`@media (max-width: 1024px){[data-prev-id="${escapeHtml(sec.id)}"]{padding:${Number(rt.padding_top ?? s.padding_top ?? 40)}px ${Number(rt.padding_right ?? s.padding_right ?? 24)}px ${Number(rt.padding_bottom ?? s.padding_bottom ?? 40)}px ${Number(rt.padding_left ?? s.padding_left ?? 24)}px !important;}}`);
      }
      if (s.responsive?.mobile && Object.keys(s.responsive.mobile).length) {
        const rm = s.responsive.mobile;
        respRules.push(`@media (max-width: 767px){[data-prev-id="${escapeHtml(sec.id)}"]{padding:${Number(rm.padding_top ?? s.padding_top ?? 24)}px ${Number(rm.padding_right ?? s.padding_right ?? 16)}px ${Number(rm.padding_bottom ?? s.padding_bottom ?? 24)}px ${Number(rm.padding_left ?? s.padding_left ?? 16)}px !important;}}`);
      }
      const topShape = s.shape_divider_top && s.shape_divider_top !== 'none'
        ? `<div class="emb-shape-divider top ${s.shape_divider_top_flip ? 'flip' : ''}" data-shape="${escapeHtml(s.shape_divider_top)}" data-color="${escapeHtml(s.shape_divider_top_color || '#ffffff')}" data-height="${Number(s.shape_divider_top_height) || 40}"></div>` : '';
      const botShape = s.shape_divider_bottom && s.shape_divider_bottom !== 'none'
        ? `<div class="emb-shape-divider bottom ${s.shape_divider_bottom_flip ? 'flip' : ''}" data-shape="${escapeHtml(s.shape_divider_bottom)}" data-color="${escapeHtml(s.shape_divider_bottom_color || '#ffffff')}" data-height="${Number(s.shape_divider_bottom_height) || 40}"></div>` : '';
      const cols = (sec.elements || []).map(col => {
        if (col.settings?.hidden) return '';
        const ws = (col.elements || []).map(w => {
          if (w.settings?.hidden) return '';
          if (w.settings?.responsive?.tablet?.font_size) {
            respRules.push(`@media (max-width: 1024px){[data-prev-id="${escapeHtml(w.id)}"] > *{font-size:${Number(w.settings.responsive.tablet.font_size)}px !important;}}`);
          }
          if (w.settings?.responsive?.mobile?.font_size) {
            respRules.push(`@media (max-width: 767px){[data-prev-id="${escapeHtml(w.id)}"] > *{font-size:${Number(w.settings.responsive.mobile.font_size)}px !important;}}`);
          }
          return `<div class="${visClass(w.settings)}" data-prev-id="${escapeHtml(w.id)}">${renderWidget(w)}</div>`;
        }).join('');
        return `<div class="${visClass(col.settings)}" style="flex:0 0 ${Number(col.width) || 100}%;max-width:${Number(col.width) || 100}%;padding:${Number(col.settings?.padding) ?? 12}px;box-sizing:border-box;display:flex;flex-direction:column;gap:8px;">${ws}</div>`;
      }).join('');
      return `<section class="${visClass(s)}" data-prev-id="${escapeHtml(sec.id)}" style="position:relative;${bg}${pad}">${topShape}<div class="emb-section-container ${s.content_width === 'full' ? '' : 'boxed'}">${cols}</div>${botShape}</section>`;
    }).join('');

    let styleTag = document.getElementById('emb-preview-responsive-css');
    if (!styleTag) {
      styleTag = document.createElement('style');
      styleTag.id = 'emb-preview-responsive-css';
      document.head.appendChild(styleTag);
    }
    styleTag.textContent = `@media (min-width:1025px){.emb-hide-desktop{display:none!important;}}@media (min-width:768px) and (max-width:1024px){.emb-hide-tablet{display:none!important;}}@media (max-width:767px){.emb-hide-mobile{display:none!important;}}${respRules.join('')}`;

    root.innerHTML = `${headerHtml}${sectionsHtml}${footerHtml}`;

    root.querySelectorAll('.emb-shape-divider[data-shape]').forEach(async (div) => {
      const svg = await ensureShapeSvg(div.dataset.shape, div.dataset.color);
      if (svg) {
        div.innerHTML = svg;
        const svgEl = div.querySelector('svg');
        if (svgEl) svgEl.style.height = `${Number(div.dataset.height) || 40}px`;
      }
    });

    if (window.EmbroiderySiteChrome?.initAll) {
      window.EmbroiderySiteChrome.initAll(root);
    }
    if (window.EmbroideryBannerSlider?.initAll) {
      window.EmbroideryBannerSlider.initAll(root);
    }

    root.querySelectorAll('button[data-tab-idx]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.widgetId;
        widgetUiState[id] = { ...(widgetUiState[id] || {}), tab: Number(btn.dataset.tabIdx) };
        render();
      });
    });
    root.querySelectorAll('button[data-acc-idx]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.widgetId;
        const idx = Number(btn.dataset.accIdx);
        const cur = widgetUiState[id]?.acc ?? 0;
        widgetUiState[id] = { ...(widgetUiState[id] || {}), acc: cur === idx ? -1 : idx };
        render();
      });
    });
    root.querySelectorAll('button[data-toggle-idx]').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.widgetId;
        const idx = Number(btn.dataset.toggleIdx);
        const prev = widgetUiState[id]?.toggle || { 0: true };
        widgetUiState[id] = { ...(widgetUiState[id] || {}), toggle: { ...prev, [idx]: !prev[idx] } };
        render();
      });
    });
  }

  async function init() {
    const id = location.pathname.split('/').pop() || 'home';
    const [res, chromeRes] = await Promise.all([
      fetch(`/api/pages/${encodeURIComponent(id)}`),
      fetch('/api/site-chrome')
    ]);
    if (!res.ok) throw new Error('Page not found');
    pageData = await res.json();
    if (chromeRes.ok) {
      siteChromeData = await chromeRes.json();
    }
    const iconFonts = Array.isArray(pageData.settings?.icon_fonts) ? pageData.settings.icon_fonts : [];
    iconFonts.forEach(font => {
      const url = String(font?.url || '').trim();
      if (url && (url.startsWith('/') || url.startsWith('https://') || url.startsWith('http://'))) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = url;
        document.head.appendChild(link);
      }
    });
    document.title = `${pageData.title} | Embroidery Preview`;
    document.getElementById('preview-title').textContent = pageData.title;
    document.getElementById('preview-export-link').href = `/api/export/${encodeURIComponent(pageData.id)}`;
    render();
  }

  init().catch(err => {
    document.getElementById('preview-root').textContent = err.message;
  });
})();
