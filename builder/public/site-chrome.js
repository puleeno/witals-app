/* Embroidery Site Chrome — Standalone Header, Menu Builder Runtime & Footer
   Exposes window.EmbroiderySiteChrome. Zero external dependencies. */
(function (root) {
  'use strict';

  const DEFAULT_MENU_SETTINGS = {
    trigger_mode: 'hover', // hover | click
    panel_animation: 'fade-up', // fade-up | fade | scale | slide-down | clip-reveal
    mobile_mode: 'slide-right', // drawer | slide-left | slide-right | fullscreen | accordion
    desktop_fullscreen_toggle: false,
    breakpoint: 960, // px width where desktop nav morphs into mobile/compact mode
    menu_align: 'center', // left | center | right
    gap: 26,
    font_size: 14,
    hover_underline: true,
    smooth_transition: true,
    panel_radius: 6,
    panel_bg: '#ffffff',
    panel_text: '#2d343a',
    panel_muted: '#6d7882',
    panel_border: '#e6e9ec'
  };

  const DEFAULT_HEADER = {
    enabled: true,
    layout: 'classic', // classic | centered | minimal | split
    brand_name: 'Embroidery',
    logo_url: '/assets/images/vibe-logo-mark.svg',
    brand_link: '/',
    width_mode: 'boxed', // boxed | full
    height: 70,
    sticky: true,
    has_border: true,
    bg_color: '#ffffff',
    text_color: '#2d343a',
    accent_color: '#B7084E',
    border_color: '#e6e9ec',
    transparent_overlay: false,
    scrolled_bg: '#ffffff',
    scrolled_text_color: '#2d343a',
    top_bar_enabled: false,
    top_bar_text: 'Performance-first page builder — clean semantic HTML & zero bloat.',
    top_bar_bg: '#1c1d21',
    top_bar_color: '#f1f3f5',
    show_cta: true,
    cta_text: 'Get Started',
    cta_link: '#features',
    menu_settings: { ...DEFAULT_MENU_SETTINGS },
    menu_items: [
      { label: 'Home', url: '#', menu_type: 'link' },
      { label: 'Features', url: '#features', menu_type: 'link' },
      { label: 'Showcase', url: '#showcase', menu_type: 'link' },
      { label: 'About', url: '#about', menu_type: 'link' },
      { label: 'Contact', url: '#contact', menu_type: 'link' }
    ]
  };

  const DEFAULT_FOOTER = {
    enabled: true,
    layout: 'columns-4',
    brand_name: 'Embroidery',
    logo_url: '/assets/images/vibe-logo-mark.svg',
    description: 'Lightweight, performance-first page builder designed for Core Web Vitals optimization and clean semantic HTML.',
    width_mode: 'boxed',
    has_border: true,
    bg_color: '#1c1d21',
    bottom_bg: '#151619',
    text_color: '#c9cfd6',
    heading_color: '#ffffff',
    accent_color: '#B7084E',
    border_color: '#2c2f36',
    copyright: '© 2026 Embroidery. All rights reserved.',
    show_socials: true,
    socials: [
      { icon: 'fa fa-facebook', url: '#', label: 'Facebook' },
      { icon: 'fa fa-twitter', url: '#', label: 'Twitter' },
      { icon: 'fa fa-github', url: '#', label: 'GitHub' },
      { icon: 'fa fa-linkedin', url: '#', label: 'LinkedIn' }
    ],
    columns: [
      {
        title: 'Product',
        links: [
          { label: 'Page Builder', url: '#' },
          { label: 'Banner Slider', url: '#' },
          { label: 'Icon Library', url: '#' },
          { label: 'Templates', url: '#' }
        ]
      },
      {
        title: 'Company',
        links: [
          { label: 'About Us', url: '#' },
          { label: 'Careers', url: '#' },
          { label: 'Blog', url: '#' },
          { label: 'Contact', url: '#' }
        ]
      },
      {
        title: 'Resources',
        links: [
          { label: 'Documentation', url: '#' },
          { label: 'Performance Guide', url: '#' },
          { label: 'Export HTML', url: '#' },
          { label: 'Support', url: '#' }
        ]
      }
    ]
  };

  const HEADER_LAYOUTS = [
    { id: 'classic', label: 'Classic', desc: 'Logo left, nav & CTA right' },
    { id: 'centered', label: 'Centered', desc: 'Stacked logo & centered nav' },
    { id: 'minimal', label: 'Minimal', desc: 'Logo & nav left, CTA right' },
    { id: 'split', label: 'Split', desc: 'Nav left, logo center, CTA right' }
  ];

  const FOOTER_LAYOUTS = [
    { id: 'columns-4', label: '4 Columns', desc: 'Brand + 3 link columns' },
    { id: 'columns-3', label: '3 Columns', desc: 'Brand + 2 link columns' },
    { id: 'centered', label: 'Centered', desc: 'Logo, inline nav & socials' },
    { id: 'minimal', label: 'Minimal', desc: 'Single compact horizontal row' }
  ];

  const MENU_TYPES = [
    { id: 'link', label: 'Link', desc: 'Simple link', icon: 'fa fa-link' },
    { id: 'dropdown', label: 'Dropdown', desc: 'Vertical panel', icon: 'fa fa-caret-square-o-down' },
    { id: 'flyout', label: 'Flyout', desc: 'Multi-level side', icon: 'fa fa-level-up fa-rotate-90' },
    { id: 'half_mega', label: 'Half Mega', desc: 'Compact 2-col', icon: 'fa fa-columns' },
    { id: 'mega', label: 'Mega Menu', desc: 'Full-width grid', icon: 'fa fa-th-large' },
    { id: 'columns', label: 'Columns', desc: 'Multi-col links', icon: 'fa fa-list-alt' }
  ];

  const PANEL_ANIMATIONS = [
    { id: 'fade-up', label: 'Fade Up' },
    { id: 'fade', label: 'Crossfade' },
    { id: 'scale', label: 'Soft Scale' },
    { id: 'slide-down', label: 'Slide Down' },
    { id: 'clip-reveal', label: 'Curtain Reveal' }
  ];

  const MOBILE_MODES = [
    { id: 'drawer', label: 'Dropdown Drawer', desc: 'Expands smoothly beneath header' },
    { id: 'slide-right', label: 'Off-Canvas Right', desc: 'Slides in from right with backdrop' },
    { id: 'slide-left', label: 'Off-Canvas Left', desc: 'Slides in from left with backdrop' },
    { id: 'fullscreen', label: 'Fullscreen Overlay', desc: 'Full-viewport editorial menu' },
    { id: 'accordion', label: 'Inline Accordion', desc: 'Compact stacked accordion panel' }
  ];

  const MENU_PRESETS = [
    {
      id: 'saas-mega',
      name: 'SaaS Mega Menu',
      desc: 'Full-width Mega Menu with 3 columns + featured showcase, Half Mega, and multi-level Flyout',
      menu_settings: { ...DEFAULT_MENU_SETTINGS, mobile_mode: 'slide-right', panel_animation: 'fade-up', trigger_mode: 'hover', breakpoint: 960 },
      menu_items: [
        {
          label: 'Platform',
          url: '#platform',
          menu_type: 'mega',
          columns: [
            {
              title: 'Builder Core',
              links: [
                { label: 'Visual Canvas', url: '#canvas', icon: 'fa fa-th-large', description: 'Drag, resize & edit inline' },
                { label: 'Header & Menu Builder', url: '#header', icon: 'fa fa-bars', description: 'Mega, flyout & fullscreen', tag: 'New' },
                { label: 'Responsive Controls', url: '#responsive', icon: 'fa fa-mobile', description: 'Per-device padding & sizing' }
              ]
            },
            {
              title: 'Media & Design',
              links: [
                { label: 'Media Library', url: '#media', icon: 'fa fa-picture-o', description: 'Custom API upload adapter' },
                { label: 'Icon Registry', url: '#icons', icon: 'fa fa-star', description: 'Extensible JS font API' },
                { label: 'Banner Slider', url: '#slider', icon: 'fa fa-sliders', description: 'Decoupled frontend player' }
              ]
            },
            {
              title: 'Delivery',
              links: [
                { label: 'Clean HTML Export', url: '#export', icon: 'fa fa-code', description: 'Zero bloat relative output' },
                { label: 'Reusable Blocks', url: '#blocks', icon: 'fa fa-bookmark', description: 'Save & share page sections' },
                { label: 'JSON Persistence', url: '#storage', icon: 'fa fa-database', description: 'Atomic file storage engine' }
              ]
            }
          ],
          featured: {
            enabled: true,
            title: 'Master Slider Showcase',
            description: 'Build crisp photographic hero sliders with smooth hardware transitions.',
            image_url: '/assets/images/ms-product-studio.jpg',
            cta_text: 'Explore Slider',
            cta_url: '#slider'
          }
        },
        {
          label: 'Solutions',
          url: '#solutions',
          menu_type: 'half_mega',
          columns: [
            {
              title: 'By Team',
              links: [
                { label: 'Product Teams', url: '#product', icon: 'fa fa-users', description: 'Ship landing pages faster' },
                { label: 'Agencies', url: '#agencies', icon: 'fa fa-briefcase', description: 'Manage reusable kits' },
                { label: 'E-Commerce', url: '#commerce', icon: 'fa fa-shopping-bag', description: 'Campaign banners & grids' }
              ]
            },
            {
              title: 'By Goal',
              links: [
                { label: 'Core Web Vitals', url: '#vitals', icon: 'fa fa-tachometer', description: 'Lightweight zero-runtime CSS' },
                { label: 'Brand Launches', url: '#launches', icon: 'fa fa-rocket', description: 'Editorial full-width stories' }
              ]
            }
          ],
          featured: {
            enabled: true,
            title: 'New Layout Kits',
            description: 'Jumpstart pages with curated sections.',
            image_url: '/assets/images/ms-architecture.jpg',
            cta_text: 'Browse Templates',
            cta_url: '#templates'
          }
        },
        {
          label: 'Resources',
          url: '#resources',
          menu_type: 'flyout',
          children: [
            {
              label: 'Documentation',
              url: '#docs',
              icon: 'fa fa-book',
              description: 'Guides & API specs',
              children: [
                { label: 'Getting Started', url: '#docs-start', icon: 'fa fa-play-circle' },
                { label: 'Media API Adapter', url: '#docs-media', icon: 'fa fa-cloud-upload' },
                { label: 'Custom Icon Fonts', url: '#docs-icons', icon: 'fa fa-font' }
              ]
            },
            {
              label: 'Developer Tools',
              url: '#devtools',
              icon: 'fa fa-terminal',
              description: 'Export & integration hooks',
              children: [
                { label: 'HTML Export Options', url: '#dev-export', icon: 'fa fa-download' },
                { label: 'Runtime JS API', url: '#dev-api', icon: 'fa fa-code' }
              ]
            },
            { label: 'Changelog', url: '#changelog', icon: 'fa fa-history', description: 'Latest releases' }
          ]
        },
        {
          label: 'Company',
          url: '#company',
          menu_type: 'dropdown',
          children: [
            { label: 'About Us', url: '#about', icon: 'fa fa-building-o', description: 'Our craft & mission' },
            { label: 'Design Manifesto', url: '#manifesto', icon: 'fa fa-compass', description: 'Speed by default' },
            { label: 'Contact', url: '#contact', icon: 'fa fa-envelope-o', description: 'Talk with our team' }
          ]
        },
        { label: 'Pricing', url: '#pricing', menu_type: 'link', highlight: 'Pro' }
      ]
    },
    {
      id: 'editorial-fullscreen',
      name: 'Fullscreen Studio Overlay',
      desc: 'Minimal header with full-viewport animated menu overlay on both desktop and mobile',
      menu_settings: { ...DEFAULT_MENU_SETTINGS, mobile_mode: 'fullscreen', desktop_fullscreen_toggle: true, panel_animation: 'clip-reveal', breakpoint: 9999 },
      menu_items: [
        {
          label: 'Selected Work',
          url: '#work',
          menu_type: 'columns',
          columns: [
            {
              title: 'Featured',
              links: [
                { label: 'Spatial Architecture', url: '#work-arch', description: 'Editorial web flagship' },
                { label: 'Coastal Hospitality', url: '#work-coast', description: 'Booking & showcase' },
                { label: 'Hardware Launch', url: '#work-hw', description: 'Interactive product story' }
              ]
            }
          ]
        },
        { label: 'Capabilities', url: '#capabilities', menu_type: 'dropdown', children: [
          { label: 'Brand Direction', url: '#brand' },
          { label: 'Interactive Systems', url: '#systems' },
          { label: 'Performance Audits', url: '#audits' }
        ]},
        { label: 'Journal', url: '#journal', menu_type: 'link' },
        { label: 'Studio', url: '#studio', menu_type: 'link' },
        { label: 'Inquiries', url: '#contact', menu_type: 'link' }
      ]
    },
    {
      id: 'commerce-half-mega',
      name: 'Retail Half-Mega + Flyout',
      desc: 'Focused 2-column Half-Mega categories with visual promo banner and classic dropdown',
      menu_settings: { ...DEFAULT_MENU_SETTINGS, mobile_mode: 'slide-left', panel_animation: 'scale', trigger_mode: 'hover', breakpoint: 900 },
      menu_items: [
        {
          label: 'Shop',
          url: '#shop',
          menu_type: 'half_mega',
          columns: [
            {
              title: 'Categories',
              links: [
                { label: 'New Arrivals', url: '#new', tag: 'New' },
                { label: 'Best Sellers', url: '#best', tag: 'Hot' },
                { label: 'Outerwear', url: '#outerwear' },
                { label: 'Accessories', url: '#accessories' }
              ]
            },
            {
              title: 'Collections',
              links: [
                { label: 'Autumn Studio', url: '#autumn' },
                { label: 'Minimal Essentials', url: '#essentials' },
                { label: 'Limited Editions', url: '#limited' }
              ]
            }
          ],
          featured: {
            enabled: true,
            title: 'Seasonal Lookbook',
            description: 'Curated editorial frames crafted for speed.',
            image_url: '/assets/images/ms-mountain-horizon.jpg',
            cta_text: 'View Collection',
            cta_url: '#autumn'
          }
        },
        {
          label: 'Categories',
          url: '#categories',
          menu_type: 'flyout',
          children: [
            { label: 'Home Objects', url: '#home', children: [
              { label: 'Lighting', url: '#lighting' },
              { label: 'Ceramics', url: '#ceramics' },
              { label: 'Textiles', url: '#textiles' }
            ]},
            { label: 'Workstation', url: '#desk', children: [
              { label: 'Desk Mats', url: '#mats' },
              { label: 'Organizers', url: '#organizers' }
            ]},
            { label: 'Gift Sets', url: '#gifts' }
          ]
        },
        { label: 'Lookbook', url: '#lookbook', menu_type: 'link' },
        { label: 'Support', url: '#support', menu_type: 'dropdown', children: [
          { label: 'Shipping & Returns', url: '#shipping' },
          { label: 'Care Guide', url: '#care' },
          { label: 'Contact Concierge', url: '#contact' }
        ]}
      ]
    },
    {
      id: 'classic-dropdown',
      name: 'Classic Dropdown',
      desc: 'Clean lightweight typography with simple single-level dropdowns',
      menu_settings: { ...DEFAULT_MENU_SETTINGS, mobile_mode: 'drawer', panel_animation: 'slide-down', trigger_mode: 'hover', breakpoint: 768 },
      menu_items: [
        { label: 'Home', url: '#', menu_type: 'link' },
        { label: 'About', url: '#about', menu_type: 'dropdown', children: [
          { label: 'Our Story', url: '#story' },
          { label: 'Leadership', url: '#team' },
          { label: 'Careers', url: '#careers' }
        ]},
        { label: 'Services', url: '#services', menu_type: 'link' },
        { label: 'Showcase', url: '#showcase', menu_type: 'link' },
        { label: 'Contact', url: '#contact', menu_type: 'link' }
      ]
    }
  ];

  function esc(str) {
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

  function safeIcon(icon) {
    return String(icon ?? '').replace(/[^a-zA-Z0-9 _-]/g, '').trim();
  }

  function normalizeMenuSettings(raw) {
    const s = raw && typeof raw === 'object' ? raw : {};
    return {
      trigger_mode: s.trigger_mode === 'click' ? 'click' : 'hover',
      panel_animation: PANEL_ANIMATIONS.some(a => a.id === s.panel_animation) ? s.panel_animation : DEFAULT_MENU_SETTINGS.panel_animation,
      mobile_mode: MOBILE_MODES.some(m => m.id === s.mobile_mode) ? s.mobile_mode : DEFAULT_MENU_SETTINGS.mobile_mode,
      desktop_fullscreen_toggle: Boolean(s.desktop_fullscreen_toggle),
      breakpoint: Math.max(480, Math.min(9999, Number(s.breakpoint) || DEFAULT_MENU_SETTINGS.breakpoint)),
      menu_align: ['left', 'center', 'right'].includes(s.menu_align) ? s.menu_align : DEFAULT_MENU_SETTINGS.menu_align,
      gap: Math.max(8, Math.min(56, Number(s.gap) || DEFAULT_MENU_SETTINGS.gap)),
      font_size: Math.max(12, Math.min(20, Number(s.font_size) || DEFAULT_MENU_SETTINGS.font_size)),
      hover_underline: s.hover_underline !== false,
      smooth_transition: s.smooth_transition !== false,
      panel_radius: Math.max(0, Math.min(20, Number(s.panel_radius ?? DEFAULT_MENU_SETTINGS.panel_radius))),
      panel_bg: s.panel_bg || DEFAULT_MENU_SETTINGS.panel_bg,
      panel_text: s.panel_text || DEFAULT_MENU_SETTINGS.panel_text,
      panel_muted: s.panel_muted || DEFAULT_MENU_SETTINGS.panel_muted,
      panel_border: s.panel_border || DEFAULT_MENU_SETTINGS.panel_border
    };
  }

  function resolveItemType(it) {
    if (it && MENU_TYPES.some(t => t.id === it.menu_type)) return it.menu_type;
    if (Array.isArray(it?.columns) && it.columns.length) return 'mega';
    if (Array.isArray(it?.children) && it.children.some(c => Array.isArray(c?.children) && c.children.length)) return 'flyout';
    if (Array.isArray(it?.children) && it.children.length) return 'dropdown';
    return 'link';
  }

  function normalizeHeader(raw) {
    const s = raw && typeof raw === 'object' ? raw : {};
    return {
      ...DEFAULT_HEADER,
      ...s,
      layout: HEADER_LAYOUTS.some(l => l.id === s.layout) ? s.layout : DEFAULT_HEADER.layout,
      height: Math.max(48, Math.min(140, Number(s.height) || DEFAULT_HEADER.height)),
      menu_settings: normalizeMenuSettings(s.menu_settings),
      menu_items: Array.isArray(s.menu_items) ? s.menu_items : DEFAULT_HEADER.menu_items
    };
  }

  function normalizeFooter(raw) {
    const s = raw && typeof raw === 'object' ? raw : {};
    return {
      ...DEFAULT_FOOTER,
      ...s,
      layout: FOOTER_LAYOUTS.some(l => l.id === s.layout) ? s.layout : DEFAULT_FOOTER.layout,
      columns: Array.isArray(s.columns) ? s.columns : DEFAULT_FOOTER.columns,
      socials: Array.isArray(s.socials) ? s.socials : DEFAULT_FOOTER.socials
    };
  }

  function renderRichLinkContent(item) {
    const ic = safeIcon(item.icon);
    const tag = item.highlight || item.tag || '';
    const iconHtml = ic ? `<i class="${esc(ic)} emb-sh-link-icon" aria-hidden="true"></i>` : '';
    const tagHtml = tag ? `<span class="emb-sh-tag">${esc(tag)}</span>` : '';
    const descHtml = item.description ? `<span class="emb-sh-link-desc">${esc(item.description)}</span>` : '';
    return `${iconHtml}<span class="emb-sh-link-text"><span class="emb-sh-link-title">${esc(item.label)}${tagHtml}</span>${descHtml}</span>`;
  }

  function renderFlyoutNodes(nodes, depth) {
    if (!Array.isArray(nodes) || !nodes.length || depth > 3) return '';
    return nodes.filter(n => n && n.label).map(n => {
      const kids = Array.isArray(n.children) ? n.children.filter(c => c && c.label) : [];
      const arrow = kids.length && depth < 3 ? `<i class="fa fa-angle-right emb-sh-sub-arrow" aria-hidden="true"></i>` : '';
      const sub = kids.length && depth < 3 ? `<ul class="emb-sh-flyout-sub">${renderFlyoutNodes(kids, depth + 1)}</ul>` : '';
      return `<li class="${kids.length && depth < 3 ? 'has-fly-sub' : ''}"><a href="${esc(safeUrl(n.url))}">${renderRichLinkContent(n)}${arrow}</a>${sub}</li>`;
    }).join('');
  }

  function renderMegaColumnsHtml(item, type) {
    const cols = Array.isArray(item.columns) ? item.columns.filter(c => c && (c.title || (Array.isArray(c.links) && c.links.length))) : [];
    const promo = item.featured && item.featured.enabled && (item.featured.title || item.featured.image_url) ? item.featured : null;
    const colCount = Math.max(1, Math.min(4, cols.length || 1));

    const colsInner = cols.map(col => `
      <div class="emb-sh-mega-col">
        ${col.title ? `<h4 class="emb-sh-mega-col-title">${esc(col.title)}</h4>` : ''}
        <ul class="emb-sh-mega-links">
          ${(Array.isArray(col.links) ? col.links : []).filter(l => l && l.label).map(l => `<li><a href="${esc(safeUrl(l.url))}">${renderRichLinkContent(l)}</a></li>`).join('')}
        </ul>
      </div>
    `).join('');

    const promoHtml = promo ? `
      <div class="emb-sh-promo">
        ${promo.image_url ? `<img class="emb-sh-promo-img" src="${esc(safeUrl(promo.image_url))}" alt="${esc(promo.title || '')}" />` : ''}
        <div class="emb-sh-promo-body">
          ${promo.title ? `<h5 class="emb-sh-promo-title">${esc(promo.title)}</h5>` : ''}
          ${promo.description ? `<p class="emb-sh-promo-desc">${esc(promo.description)}</p>` : ''}
          ${promo.cta_text ? `<a class="emb-sh-promo-cta" href="${esc(safeUrl(promo.cta_url))}">${esc(promo.cta_text)} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>` : ''}
        </div>
      </div>
    ` : '';

    const gridCols = promo
      ? (type === 'half_mega' ? '1.5fr 1fr' : '2.2fr 1fr')
      : '1fr';

    return `<div class="emb-sh-mega-inner" style="grid-template-columns:${gridCols};">
      <div class="emb-sh-mega-cols" style="grid-template-columns:repeat(${type === 'half_mega' ? Math.min(2, colCount) : colCount}, minmax(0, 1fr));">${colsInner || '<div style="font-size:12px;opacity:0.6;">Add columns in Menu Builder</div>'}</div>
      ${promoHtml}
    </div>`;
  }

  function renderDesktopMenuItem(it, idx, opts) {
    const type = resolveItemType(it);
    const ic = safeIcon(it.icon);
    const tag = it.highlight ? `<span class="emb-sh-tag">${esc(it.highlight)}</span>` : '';
    const iconHtml = ic ? `<i class="${esc(ic)} emb-sh-nav-icon" aria-hidden="true"></i>` : '';
    const kids = Array.isArray(it.children) ? it.children.filter(c => c && c.label) : [];
    const cols = Array.isArray(it.columns) ? it.columns : [];
    const hasMega = (type === 'mega' || type === 'half_mega' || type === 'columns') && (cols.length || (it.featured && it.featured.enabled));
    const hasDrop = type === 'dropdown' && kids.length;
    const hasFlyout = type === 'flyout' && kids.length;
    const hasPanel = hasMega || hasDrop || hasFlyout;

    const liClasses = [
      hasPanel ? 'has-panel' : '',
      type === 'mega' && hasPanel ? 'is-mega-host' : '',
      `item-type-${type}`,
      opts && opts.openIndex === idx && hasPanel ? 'is-open' : ''
    ].filter(Boolean).join(' ');

    const caret = hasPanel ? `<i class="fa fa-angle-down emb-sh-caret" aria-hidden="true"></i>` : '';
    let panelHtml = '';

    if (hasDrop) {
      panelHtml = `<ul class="emb-sh-panel emb-sh-sub">${kids.map(ch => `<li><a href="${esc(safeUrl(ch.url))}">${renderRichLinkContent(ch)}</a></li>`).join('')}</ul>`;
    } else if (hasFlyout) {
      panelHtml = `<ul class="emb-sh-panel emb-sh-flyout">${renderFlyoutNodes(kids, 1)}</ul>`;
    } else if (hasMega) {
      const panelCls = type === 'mega'
        ? 'emb-sh-panel emb-sh-mega'
        : type === 'half_mega'
          ? 'emb-sh-panel emb-sh-half-mega'
          : 'emb-sh-panel emb-sh-columns-panel';
      panelHtml = `<div class="${panelCls}">${renderMegaColumnsHtml(it, type)}</div>`;
    }

    return `<li class="${liClasses}" data-emb-nav-idx="${idx}"><a href="${esc(safeUrl(it.url))}" ${hasPanel ? 'aria-haspopup="true" aria-expanded="false"' : ''}>${iconHtml}<span>${esc(it.label)}</span>${tag}${caret}</a>${panelHtml}</li>`;
  }

  function renderMobileMenuItems(items) {
    return items.filter(it => it && it.label).map((it, idx) => {
      const type = resolveItemType(it);
      const ic = safeIcon(it.icon);
      const iconHtml = ic ? `<i class="${esc(ic)}" style="opacity:0.75;width:16px;text-align:center;" aria-hidden="true"></i>` : '';
      const tag = it.highlight ? `<span class="emb-sh-tag">${esc(it.highlight)}</span>` : '';

      let subRows = '';
      if (type === 'mega' || type === 'half_mega' || type === 'columns') {
        const cols = Array.isArray(it.columns) ? it.columns : [];
        subRows = cols.map(col => {
          const head = col.title ? `<li class="emb-sh-drawer-sub-group">${esc(col.title)}</li>` : '';
          const links = (Array.isArray(col.links) ? col.links : []).filter(l => l && l.label).map(l => {
            const lic = safeIcon(l.icon);
            return `<li><a href="${esc(safeUrl(l.url))}">${lic ? `<i class="${esc(lic)}" aria-hidden="true"></i>` : ''}${esc(l.label)}</a></li>`;
          }).join('');
          return head + links;
        }).join('');
      } else {
        const kids = Array.isArray(it.children) ? it.children.filter(c => c && c.label) : [];
        subRows = kids.map(ch => {
          const cic = safeIcon(ch.icon);
          const gKids = Array.isArray(ch.children) ? ch.children.filter(g => g && g.label) : [];
          const nested = gKids.length
            ? `<ul class="emb-sh-drawer-sub" style="padding-left:14px;">${gKids.map(g => `<li><a href="${esc(safeUrl(g.url))}">${esc(g.label)}</a></li>`).join('')}</ul>`
            : '';
          return `<li><a href="${esc(safeUrl(ch.url))}">${cic ? `<i class="${esc(cic)}" aria-hidden="true"></i>` : ''}${esc(ch.label)}</a>${nested}</li>`;
        }).join('');
      }

      const hasSub = Boolean(subRows);
      return `<li class="emb-sh-drawer-item" data-emb-mob-idx="${idx}">
        <div class="emb-sh-drawer-row">
          <a href="${esc(safeUrl(it.url))}">${iconHtml}<span>${esc(it.label)}</span>${tag}</a>
          ${hasSub ? `<button type="button" class="emb-sh-acc-btn" data-emb-acc-toggle aria-label="Expand submenu"><i class="fa fa-angle-down" aria-hidden="true"></i></button>` : ''}
        </div>
        ${hasSub ? `<div class="emb-sh-drawer-sub-wrap"><ul class="emb-sh-drawer-sub">${subRows}</ul></div>` : ''}
      </li>`;
    }).join('');
  }

  function renderHeader(raw, opts) {
    const h = normalizeHeader(raw);
    const ms = h.menu_settings;
    const renderOpts = opts && typeof opts === 'object' ? opts : {};

    const classes = [
      'emb-site-header',
      `layout-${h.layout}`,
      h.width_mode === 'full' ? 'is-fullwidth' : 'is-boxed',
      h.sticky ? 'is-sticky' : '',
      h.has_border ? 'has-border' : '',
      h.transparent_overlay ? 'is-transparent' : '',
      `trigger-${ms.trigger_mode}`,
      `anim-${ms.panel_animation}`,
      `mobile-mode-${ms.mobile_mode}`,
      `nav-align-${ms.menu_align}`,
      ms.hover_underline ? 'has-hover-line' : '',
      ms.desktop_fullscreen_toggle ? 'has-desktop-overlay-btn' : '',
      renderOpts.mobileOpen ? 'mobile-open' : ''
    ].filter(Boolean).join(' ');

    const style = [
      `--sh-bg:${esc(h.bg_color)}`,
      `--sh-text:${esc(h.text_color)}`,
      `--sh-accent:${esc(h.accent_color)}`,
      `--sh-border:${esc(h.border_color)}`,
      `--sh-scrolled-bg:${esc(h.scrolled_bg || '#ffffff')}`,
      `--sh-scrolled-text:${esc(h.scrolled_text_color || '#2d343a')}`,
      `--sh-height:${h.height}px`,
      `--sh-topbar-bg:${esc(h.top_bar_bg)}`,
      `--sh-topbar-text:${esc(h.top_bar_color)}`,
      `--sh-menu-gap:${ms.gap}px`,
      `--sh-menu-size:${ms.font_size}px`,
      `--sh-panel-bg:${esc(ms.panel_bg)}`,
      `--sh-panel-text:${esc(ms.panel_text)}`,
      `--sh-panel-muted:${esc(ms.panel_muted)}`,
      `--sh-panel-border:${esc(ms.panel_border)}`,
      `--sh-panel-radius:${ms.panel_radius}px`
    ].join(';');

    const topBar = h.top_bar_enabled && h.top_bar_text
      ? `<div class="emb-sh-topbar">${esc(h.top_bar_text)}</div>` : '';

    const brandHtml = `<a class="emb-sh-brand" href="${esc(safeUrl(h.brand_link))}">
      ${h.logo_url ? `<img src="${esc(safeUrl(h.logo_url))}" alt="${esc(h.brand_name)}" />` : ''}
      <span>${esc(h.brand_name)}</span>
    </a>`;

    const desktopNav = `<div class="emb-sh-nav-wrap"><ul class="emb-sh-nav">${h.menu_items.map((it, i) => renderDesktopMenuItem(it, i, renderOpts)).join('')}</ul></div>`;
    const ctaHtml = h.show_cta && h.cta_text
      ? `<a class="emb-sh-cta emb-sh-cta-desktop" href="${esc(safeUrl(h.cta_link))}">${esc(h.cta_text)}</a>` : '';
    const burgerHtml = `<button type="button" class="emb-sh-burger" data-emb-burger aria-label="Toggle menu" aria-expanded="${renderOpts.mobileOpen ? 'true' : 'false'}"><i class="fa ${renderOpts.mobileOpen ? 'fa-times' : 'fa-bars'}" aria-hidden="true"></i></button>`;

    let inner = '';
    if (h.layout === 'minimal') {
      inner = `<div class="emb-sh-main">${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}</div><div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
    } else if (h.layout === 'split') {
      inner = `${ms.desktop_fullscreen_toggle ? '<div></div>' : desktopNav}${brandHtml}<div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
    } else if (h.layout === 'centered') {
      inner = `${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}<div class="emb-sh-actions">${burgerHtml}</div>`;
    } else {
      inner = `${brandHtml}${ms.desktop_fullscreen_toggle ? '' : desktopNav}<div class="emb-sh-actions">${ctaHtml}${burgerHtml}</div>`;
    }

    const overlayHead = `<div class="emb-sh-overlay-head">
      ${brandHtml}
      <button type="button" class="emb-sh-overlay-close" data-emb-overlay-close aria-label="Close menu"><i class="fa fa-times" aria-hidden="true"></i></button>
    </div>`;

    const drawerHtml = `<div class="emb-sh-backdrop" data-emb-backdrop></div>
      <div class="emb-sh-drawer" data-emb-drawer role="dialog" aria-label="Navigation menu">
        ${overlayHead}
        <div class="emb-sh-drawer-scroll">
          <ul class="emb-sh-drawer-list">${renderMobileMenuItems(h.menu_items)}</ul>
          ${h.show_cta && h.cta_text ? `<a class="emb-sh-cta" style="width:100%;max-width:320px;" href="${esc(safeUrl(h.cta_link))}">${esc(h.cta_text)}</a>` : ''}
        </div>
      </div>`;

    return `<header class="${classes}" style="${style}" data-emb-header data-emb-breakpoint="${ms.breakpoint}" data-emb-trigger="${ms.trigger_mode}" data-emb-mobile-mode="${ms.mobile_mode}">
      ${topBar}
      <div class="emb-sh-inner">${inner}</div>
      ${drawerHtml}
    </header>`;
  }

  function renderFooter(raw) {
    const f = normalizeFooter(raw);
    const classes = [
      'emb-site-footer',
      `layout-${f.layout}`,
      f.width_mode === 'full' ? 'is-fullwidth' : 'is-boxed',
      f.has_border ? 'has-border' : ''
    ].filter(Boolean).join(' ');

    const style = [
      `--sf-bg:${esc(f.bg_color)}`,
      `--sf-bottom-bg:${esc(f.bottom_bg)}`,
      `--sf-text:${esc(f.text_color)}`,
      `--sf-heading:${esc(f.heading_color)}`,
      `--sf-accent:${esc(f.accent_color)}`,
      `--sf-border:${esc(f.border_color)}`
    ].join(';');

    const brandHtml = `<a class="emb-sf-brand" href="/">
      ${f.logo_url ? `<img src="${esc(safeUrl(f.logo_url))}" alt="${esc(f.brand_name)}" />` : ''}
      <span>${esc(f.brand_name)}</span>
    </a>`;

    const socialsHtml = f.show_socials && f.socials.length
      ? `<div class="emb-sf-socials">${f.socials.map(so =>
          `<a class="emb-sf-social" href="${esc(safeUrl(so.url))}" aria-label="${esc(so.label || 'Social')}"><i class="${esc(safeIcon(so.icon) || 'fa fa-link')}" aria-hidden="true"></i></a>`
        ).join('')}</div>`
      : '';

    const flatLinks = f.columns.flatMap(col => (col.links || [])).slice(0, 6);

    let bodyHtml = '';
    if (f.layout === 'minimal') {
      bodyHtml = `<div class="emb-sf-inner"><div class="emb-sf-min-row">
        ${brandHtml}
        <ul class="emb-sf-inline-links">${flatLinks.map(l => `<li><a href="${esc(safeUrl(l.url))}">${esc(l.label)}</a></li>`).join('')}</ul>
        <div style="font-size:12px;">${esc(f.copyright)}</div>
      </div></div>`;
    } else if (f.layout === 'centered') {
      bodyHtml = `<div class="emb-sf-inner">
        ${brandHtml}
        ${f.description ? `<p class="emb-sf-desc">${esc(f.description)}</p>` : ''}
        <ul class="emb-sf-inline-links">${flatLinks.map(l => `<li><a href="${esc(safeUrl(l.url))}">${esc(l.label)}</a></li>`).join('')}</ul>
        ${socialsHtml}
      </div>
      <div class="emb-sf-bottom"><div class="emb-sf-bottom-inner"><span>${esc(f.copyright)}</span></div></div>`;
    } else {
      const colLimit = f.layout === 'columns-3' ? 2 : 3;
      const colsHtml = f.columns.slice(0, colLimit).map(col => `
        <div>
          <h4 class="emb-sf-col-title">${esc(col.title)}</h4>
          <ul class="emb-sf-links">
            ${(col.links || []).map(l => `<li><a href="${esc(safeUrl(l.url))}">${esc(l.label)}</a></li>`).join('')}
          </ul>
        </div>
      `).join('');
      bodyHtml = `<div class="emb-sf-inner">
        <div class="emb-sf-grid">
          <div>
            ${brandHtml}
            ${f.description ? `<p class="emb-sf-desc">${esc(f.description)}</p>` : ''}
            ${socialsHtml}
          </div>
          ${colsHtml}
        </div>
      </div>
      <div class="emb-sf-bottom"><div class="emb-sf-bottom-inner">
        <span>${esc(f.copyright)}</span>
        <span style="opacity:0.75;">Built with Embroidery</span>
      </div></div>`;
    }

    return `<footer class="${classes}" style="${style}" data-emb-footer>${bodyHtml}</footer>`;
  }

  function clampPanelPosition(header, li) {
    const panel = li.querySelector(':scope > .emb-sh-panel');
    if (!panel || panel.classList.contains('emb-sh-mega')) return;
    panel.classList.remove('is-flip-x');
    panel.style.setProperty('--panel-shift-x', '0px');
    const hdrRect = header.getBoundingClientRect();
    const pRect = panel.getBoundingClientRect();
    if (pRect.width > 0 && pRect.right > hdrRect.right - 12) {
      panel.classList.add('is-flip-x');
      const flippedRect = panel.getBoundingClientRect();
      if (flippedRect.left < hdrRect.left + 12) {
        const shift = (hdrRect.left + 12) - flippedRect.left;
        panel.style.setProperty('--panel-shift-x', `${Math.round(shift)}px`);
      }
    }
    // Check nested flyout children
    panel.querySelectorAll('.emb-sh-flyout-sub').forEach(sub => {
      sub.classList.remove('is-flip-x');
      const sRect = sub.getBoundingClientRect();
      if (sRect.width > 0 && sRect.right > hdrRect.right - 12) {
        sub.classList.add('is-flip-x');
      }
    });
  }

  function updateBreakpointState(header) {
    const bp = Number(header.dataset.embBreakpoint) || 960;
    const width = header.getBoundingClientRect().width || window.innerWidth;
    let nextState = 'desktop';
    if (width <= 600) nextState = 'mobile';
    else if (width < bp) nextState = 'compact';
    if (header.dataset.embBpState !== nextState) {
      header.dataset.embBpState = nextState;
      if (nextState === 'desktop' && !header.classList.contains('has-desktop-overlay-btn')) {
        header.classList.remove('mobile-open');
      }
    }
  }

  function initAll(scope, scrollContainer) {
    const rootEl = scope || document;
    const scroller = scrollContainer || window;

    rootEl.querySelectorAll('[data-emb-header]').forEach(header => {
      const btn = header.querySelector('[data-emb-burger]');
      const closeBtn = header.querySelector('[data-emb-overlay-close]');
      const backdrop = header.querySelector('[data-emb-backdrop]');

      const setMobileOpen = (open) => {
        header.classList.toggle('mobile-open', open);
        if (btn) {
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
          const icon = btn.querySelector('i');
          if (icon) icon.className = open ? 'fa fa-times' : 'fa fa-bars';
        }
      };

      if (btn && btn.dataset.embBound !== '1') {
        btn.dataset.embBound = '1';
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          setMobileOpen(!header.classList.contains('mobile-open'));
        });
      }

      if (closeBtn && closeBtn.dataset.embBound !== '1') {
        closeBtn.dataset.embBound = '1';
        closeBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          setMobileOpen(false);
        });
      }

      if (backdrop && backdrop.dataset.embBound !== '1') {
        backdrop.dataset.embBound = '1';
        backdrop.addEventListener('click', () => setMobileOpen(false));
      }

      // Mobile accordion submenu toggles
      header.querySelectorAll('[data-emb-acc-toggle]').forEach(accBtn => {
        if (accBtn.dataset.embBound === '1') return;
        accBtn.dataset.embBound = '1';
        accBtn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          const item = accBtn.closest('.emb-sh-drawer-item');
          if (item) item.classList.toggle('is-acc-open');
        });
      });

      // Desktop menu panel positioning, hover-intent & click trigger
      const triggerMode = header.dataset.embTrigger || 'hover';
      const panelItems = header.querySelectorAll('.emb-sh-nav > li.has-panel');
      let closeTimer = null;

      panelItems.forEach(li => {
        if (li.dataset.embMenuBound === '1') return;
        li.dataset.embMenuBound = '1';
        const link = li.querySelector(':scope > a');

        const openItem = () => {
          clearTimeout(closeTimer);
          panelItems.forEach(other => {
            if (other !== li) {
              other.classList.remove('is-open');
              other.querySelector(':scope > a')?.setAttribute('aria-expanded', 'false');
            }
          });
          li.classList.add('is-open');
          link?.setAttribute('aria-expanded', 'true');
          clampPanelPosition(header, li);
        };

        const closeItemDelayed = () => {
          clearTimeout(closeTimer);
          closeTimer = setTimeout(() => {
            li.classList.remove('is-open');
            link?.setAttribute('aria-expanded', 'false');
          }, 160);
        };

        if (triggerMode === 'hover') {
          li.addEventListener('mouseenter', openItem);
          li.addEventListener('mouseleave', closeItemDelayed);
          li.addEventListener('focusin', () => clampPanelPosition(header, li));
        } else if (link) {
          link.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (li.classList.contains('is-open')) {
              li.classList.remove('is-open');
              link.setAttribute('aria-expanded', 'false');
            } else {
              openItem();
            }
          });
        }
      });

      if (header.dataset.embDocBound !== '1') {
        header.dataset.embDocBound = '1';
        document.addEventListener('click', (e) => {
          if (!header.contains(e.target)) {
            header.querySelectorAll('.emb-sh-nav > li.is-open').forEach(li => {
              li.classList.remove('is-open');
              li.querySelector(':scope > a')?.setAttribute('aria-expanded', 'false');
            });
          }
        });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') {
            setMobileOpen(false);
            header.querySelectorAll('.emb-sh-nav > li.is-open').forEach(li => {
              li.classList.remove('is-open');
              li.querySelector(':scope > a')?.setAttribute('aria-expanded', 'false');
            });
          }
        });
      }

      // Smooth ResizeObserver for container-aware responsive morphing
      if (header.dataset.embResizeBound !== '1') {
        header.dataset.embResizeBound = '1';
        updateBreakpointState(header);
        if (typeof ResizeObserver !== 'undefined') {
          const ro = new ResizeObserver(() => {
            updateBreakpointState(header);
            header.querySelectorAll('.emb-sh-nav > li.is-open').forEach(li => clampPanelPosition(header, li));
          });
          ro.observe(header);
        } else {
          window.addEventListener('resize', () => updateBreakpointState(header), { passive: true });
        }
      } else {
        updateBreakpointState(header);
      }

      // Sticky scrolled state
      if (header.dataset.embScrollBound !== '1') {
        header.dataset.embScrollBound = '1';
        const onScroll = () => {
          const y = scroller === window ? window.scrollY : (scroller.scrollTop || 0);
          header.classList.toggle('is-scrolled', y > 24);
        };
        scroller.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
      }
    });
  }

  root.EmbroiderySiteChrome = {
    DEFAULT_HEADER,
    DEFAULT_FOOTER,
    DEFAULT_MENU_SETTINGS,
    HEADER_LAYOUTS,
    FOOTER_LAYOUTS,
    MENU_TYPES,
    PANEL_ANIMATIONS,
    MOBILE_MODES,
    MENU_PRESETS,
    normalizeHeader,
    normalizeFooter,
    normalizeMenuSettings,
    renderHeader,
    renderFooter,
    initAll
  };
})(typeof window !== 'undefined' ? window : this);
