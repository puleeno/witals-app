(function (global) {
  'use strict';

  const RECENT_KEY = 'emb_recent_icons_v1';
  const libraries = new Map();
  const loadedStylesheets = new Set();
  let pickerHandler = null;

  function isSafeStylesheetUrl(url) {
    const s = String(url || '').trim();
    if (!s) return false;
    return s.startsWith('/') || s.startsWith('https://') || s.startsWith('http://');
  }

  function injectStylesheet(url, id) {
    if (!isSafeStylesheetUrl(url) || loadedStylesheets.has(url)) return;
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = url;
    link.dataset.embIconFont = id || 'custom';
    document.head.appendChild(link);
    loadedStylesheets.add(url);
  }

  function normalizeLabel(name) {
    return String(name || '')
      .replace(/^(fa-|eicon-|bi-|ri-|ti-|icon-)/, '')
      .replace(/[-_]+/g, ' ')
      .replace(/\b\w/g, (c) => c.toUpperCase())
      .trim();
  }

  function normalizeIcon(entry, libraryId, prefix) {
    if (typeof entry === 'string') {
      const trimmed = entry.trim();
      const className = trimmed.includes(' ')
        ? trimmed
        : (prefix ? `${prefix} ${trimmed}`.trim() : trimmed);
      const rawName = trimmed.split(/\s+/).pop() || trimmed;
      return {
        name: rawName,
        className,
        label: normalizeLabel(rawName),
        category: 'General',
        keywords: [rawName, normalizeLabel(rawName).toLowerCase()],
        library: libraryId
      };
    }
    const rawName = String(entry.name || entry.className || '').trim();
    const className = String(entry.className || (prefix ? `${prefix} ${rawName}` : rawName)).trim();
    const label = String(entry.label || normalizeLabel(rawName));
    const category = String(entry.category || 'General');
    const kw = Array.isArray(entry.keywords)
      ? entry.keywords.map(k => String(k).toLowerCase())
      : [];
    return {
      name: rawName,
      className,
      label,
      category,
      keywords: Array.from(new Set([rawName.toLowerCase(), label.toLowerCase(), category.toLowerCase(), ...kw])),
      library: libraryId
    };
  }

  /**
   * Register a new icon font library (or override an existing one).
   * @param {string} id Unique library ID (e.g., 'bootstrap-icons', 'remixicon', 'material')
   * @param {object} config { label, prefix, url?, icons, version?, builtin? }
   */
  function registerLibrary(id, config = {}) {
    const libId = String(id || '').trim().toLowerCase().replace(/[^a-z0-9_-]/g, '');
    if (!libId) throw new Error('Icon library id is required');
    const label = String(config.label || libId);
    const prefix = String(config.prefix ?? '').trim();
    const url = config.url ? String(config.url).trim() : '';
    const version = String(config.version || '1.0.0');
    const builtin = Boolean(config.builtin);
    const rawIcons = Array.isArray(config.icons) ? config.icons : [];
    const icons = rawIcons.map(it => normalizeIcon(it, libId, prefix)).filter(it => it.className);

    if (url && !builtin) {
      injectStylesheet(url, libId);
    }

    const record = { id: libId, label, prefix, url, version, builtin, icons };
    libraries.set(libId, record);

    if (typeof config.onLoad === 'function') {
      try { config.onLoad(record); } catch { /* ignore user callback error */ }
    }

    global.dispatchEvent(new CustomEvent('embroidery:icons:registered', { detail: { id: libId, library: record } }));
    return record;
  }

  function unregisterLibrary(id) {
    const libId = String(id || '').trim().toLowerCase();
    const lib = libraries.get(libId);
    if (!lib || lib.builtin) return false;
    libraries.delete(libId);
    global.dispatchEvent(new CustomEvent('embroidery:icons:unregistered', { detail: { id: libId } }));
    return true;
  }

  /**
   * Append additional icons to an already-registered library.
   * @param {string} libraryId
   * @param {Array<string|object>} icons
   */
  function registerIcons(libraryId, icons) {
    const lib = libraries.get(String(libraryId || '').trim().toLowerCase());
    if (!lib) throw new Error(`Icon library "${libraryId}" is not registered`);
    if (!Array.isArray(icons)) return lib.icons.length;
    const existing = new Set(lib.icons.map(i => i.className));
    icons.forEach(entry => {
      const normalized = normalizeIcon(entry, lib.id, lib.prefix);
      if (normalized.className && !existing.has(normalized.className)) {
        lib.icons.push(normalized);
        existing.add(normalized.className);
      }
    });
    global.dispatchEvent(new CustomEvent('embroidery:icons:registered', { detail: { id: lib.id, library: lib } }));
    return lib.icons.length;
  }

  function getLibraries() {
    return Array.from(libraries.values());
  }

  function getLibrary(id) {
    return libraries.get(String(id || '').trim().toLowerCase()) || null;
  }

  function getCategories(libraryId = 'all') {
    const set = new Set();
    const libs = libraryId && libraryId !== 'all'
      ? (libraries.has(libraryId) ? [libraries.get(libraryId)] : [])
      : Array.from(libraries.values());
    libs.forEach(lib => lib.icons.forEach(i => set.add(i.category || 'General')));
    return Array.from(set).sort((a, b) => a.localeCompare(b));
  }

  function getAllIcons({ library = 'all', category = 'all', query = '' } = {}) {
    const q = String(query || '').trim().toLowerCase();
    const libs = library && library !== 'all'
      ? (libraries.has(library) ? [libraries.get(library)] : [])
      : Array.from(libraries.values());
    const out = [];
    libs.forEach(lib => {
      lib.icons.forEach(icon => {
        if (category && category !== 'all' && icon.category !== category) return;
        if (q) {
          const hit = icon.className.toLowerCase().includes(q)
            || icon.label.toLowerCase().includes(q)
            || icon.keywords.some(k => k.includes(q));
          if (!hit) return;
        }
        out.push(icon);
      });
    });
    return out;
  }

  function findIcon(className) {
    const target = String(className || '').trim();
    if (!target) return null;
    for (const lib of libraries.values()) {
      const found = lib.icons.find(i => i.className === target);
      if (found) return { ...found, libraryLabel: lib.label };
    }
    return null;
  }

  function getRecentIcons() {
    try {
      const raw = global.localStorage?.getItem(RECENT_KEY);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed.slice(0, 12) : [];
    } catch {
      return [];
    }
  }

  function addRecentIcon(className) {
    const cls = String(className || '').trim();
    if (!cls) return;
    const next = [cls, ...getRecentIcons().filter(c => c !== cls)].slice(0, 12);
    try {
      global.localStorage?.setItem(RECENT_KEY, JSON.stringify(next));
    } catch { /* ignore storage errors */ }
  }

  function getCustomStylesheetUrls() {
    const urls = [];
    libraries.forEach(lib => {
      if (!lib.builtin && isSafeStylesheetUrl(lib.url)) {
        urls.push({ id: lib.id, label: lib.label, url: lib.url });
      }
    });
    return urls;
  }

  function setPickerHandler(fn) {
    pickerHandler = typeof fn === 'function' ? fn : null;
  }

  function openPicker(options = {}) {
    if (!pickerHandler) {
      throw new Error('Embroidery Icon Picker UI is not mounted');
    }
    return pickerHandler(options);
  }

  // ---------- Built-in Font Awesome 4.7 Icons ----------
  const FA_BY_CATEGORY = {
    Interface: [
      'fa-bolt', 'fa-star', 'fa-star-o', 'fa-heart', 'fa-heart-o', 'fa-check', 'fa-check-circle', 'fa-check-square',
      'fa-times', 'fa-times-circle', 'fa-plus', 'fa-plus-circle', 'fa-minus', 'fa-minus-circle', 'fa-info-circle',
      'fa-question-circle', 'fa-exclamation-triangle', 'fa-exclamation-circle', 'fa-bell', 'fa-bell-o', 'fa-bookmark',
      'fa-flag', 'fa-home', 'fa-cog', 'fa-cogs', 'fa-wrench', 'fa-sliders', 'fa-filter', 'fa-search', 'fa-search-plus',
      'fa-lock', 'fa-unlock', 'fa-shield', 'fa-key', 'fa-eye', 'fa-eye-slash', 'fa-trash', 'fa-pencil', 'fa-edit',
      'fa-clock-o', 'fa-calendar', 'fa-fire', 'fa-magic', 'fa-gift', 'fa-trophy', 'fa-thumbs-up', 'fa-lightbulb-o',
      'fa-rocket', 'fa-compass', 'fa-globe', 'fa-map-marker', 'fa-tag', 'fa-tags', 'fa-dashboard', 'fa-spinner'
    ],
    Arrows: [
      'fa-arrow-up', 'fa-arrow-down', 'fa-arrow-left', 'fa-arrow-right', 'fa-chevron-up', 'fa-chevron-down',
      'fa-chevron-left', 'fa-chevron-right', 'fa-angle-up', 'fa-angle-down', 'fa-angle-left', 'fa-angle-right',
      'fa-caret-up', 'fa-caret-down', 'fa-caret-left', 'fa-caret-right', 'fa-exchange', 'fa-refresh', 'fa-repeat',
      'fa-undo', 'fa-external-link', 'fa-sign-in', 'fa-sign-out', 'fa-expand', 'fa-compress', 'fa-arrows', 'fa-random'
    ],
    Business: [
      'fa-briefcase', 'fa-building', 'fa-building-o', 'fa-line-chart', 'fa-bar-chart', 'fa-pie-chart', 'fa-area-chart',
      'fa-money', 'fa-credit-card', 'fa-shopping-cart', 'fa-shopping-bag', 'fa-usd', 'fa-eur', 'fa-bank', 'fa-percent',
      'fa-users', 'fa-user', 'fa-user-plus', 'fa-handshake-o', 'fa-certificate', 'fa-suitcase', 'fa-balance-scale',
      'fa-bullhorn', 'fa-truck', 'fa-cubes', 'fa-diamond', 'fa-bullseye', 'fa-life-ring', 'fa-support'
    ],
    Communication: [
      'fa-envelope', 'fa-envelope-o', 'fa-phone', 'fa-mobile', 'fa-comment', 'fa-comments', 'fa-comments-o',
      'fa-paper-plane', 'fa-inbox', 'fa-rss', 'fa-share-alt', 'fa-reply', 'fa-fax', 'fa-at', 'fa-microphone'
    ],
    Media: [
      'fa-image', 'fa-camera', 'fa-video-camera', 'fa-film', 'fa-play', 'fa-play-circle', 'fa-pause', 'fa-stop',
      'fa-music', 'fa-headphones', 'fa-volume-up', 'fa-picture-o', 'fa-file', 'fa-file-text-o', 'fa-file-pdf-o',
      'fa-file-image-o', 'fa-folder', 'fa-folder-open', 'fa-download', 'fa-upload', 'fa-cloud', 'fa-cloud-upload',
      'fa-cloud-download', 'fa-print', 'fa-book', 'fa-bookmark-o'
    ],
    Code: [
      'fa-code', 'fa-terminal', 'fa-bug', 'fa-database', 'fa-server', 'fa-laptop', 'fa-desktop', 'fa-tablet',
      'fa-sitemap', 'fa-code-fork', 'fa-plug', 'fa-hdd-o', 'fa-wifi', 'fa-bluetooth', 'fa-microchip', 'fa-cubes',
      'fa-flask', 'fa-puzzle-piece', 'fa-qrcode', 'fa-tachometer', 'fa-html5', 'fa-css3', 'fa-git'
    ],
    Layout: [
      'fa-bars', 'fa-th', 'fa-th-large', 'fa-th-list', 'fa-list', 'fa-list-ul', 'fa-list-ol', 'fa-columns',
      'fa-table', 'fa-align-left', 'fa-align-center', 'fa-align-right', 'fa-align-justify', 'fa-clone', 'fa-copy',
      'fa-window-maximize', 'fa-square-o', 'fa-circle-o', 'fa-object-group', 'fa-layer-group', 'fa-paint-brush', 'fa-crop'
    ],
    Social: [
      'fa-facebook', 'fa-twitter', 'fa-instagram', 'fa-linkedin', 'fa-youtube', 'fa-youtube-play', 'fa-github',
      'fa-gitlab', 'fa-dribbble', 'fa-behance', 'fa-pinterest', 'fa-reddit', 'fa-slack', 'fa-telegram', 'fa-whatsapp',
      'fa-wordpress', 'fa-medium', 'fa-stack-overflow', 'fa-twitch', 'fa-spotify', 'fa-soundcloud', 'fa-codepen'
    ]
  };

  const faIcons = [];
  Object.keys(FA_BY_CATEGORY).forEach(cat => {
    FA_BY_CATEGORY[cat].forEach(name => {
      faIcons.push({ name, className: `fa ${name}`, category: cat });
    });
  });

  registerLibrary('fa', {
    label: 'Font Awesome 4.7',
    prefix: 'fa',
    version: '4.7.0',
    builtin: true,
    icons: faIcons
  });

  // ---------- Built-in Embroidery Icons (eicons) ----------
  const EICONS_BY_CATEGORY = {
    Branding: [
      'eicon-embroidery', 'eicon-embroidery-square', 'eicon-logo', 'eicon-hypster', 'eicon-nerd',
      'eicon-nerd-chuckle', 'eicon-nerd-wink', 'eicon-wordpress', 'eicon-woocommerce', 'eicon-php7'
    ],
    Layout: [
      'eicon-section', 'eicon-inner-section', 'eicon-column', 'eicon-columns', 'eicon-divider',
      'eicon-divider-shape', 'eicon-spacer', 'eicon-sidebar', 'eicon-menu-bar', 'eicon-menu-toggle',
      'eicon-nav-menu', 'eicon-apps', 'eicon-h-align-left', 'eicon-h-align-center', 'eicon-h-align-right',
      'eicon-v-align-top', 'eicon-v-align-middle', 'eicon-v-align-bottom'
    ],
    Widgets: [
      'eicon-type-tool', 'eicon-heading', 'eicon-button', 'eicon-dual-button', 'eicon-icon-box', 'eicon-image-box',
      'eicon-info-box', 'eicon-flip-box', 'eicon-call-to-action', 'eicon-tabs', 'eicon-accordion', 'eicon-toggle',
      'eicon-counter', 'eicon-countdown', 'eicon-skill-bar', 'eicon-testimonial', 'eicon-price-table',
      'eicon-price-list', 'eicon-alert', 'eicon-bullet-list', 'eicon-social-icons', 'eicon-google-maps',
      'eicon-coding', 'eicon-shortcode', 'eicon-anchor', 'eicon-form-horizontal', 'eicon-table', 'eicon-time-line'
    ],
    Media: [
      'eicon-insert-image', 'eicon-photo-library', 'eicon-gallery-grid', 'eicon-gallery-masonry', 'eicon-carousel',
      'eicon-media-carousel', 'eicon-slider-push', 'eicon-slideshow', 'eicon-youtube', 'eicon-play', 'eicon-headphones',
      'eicon-device-desktop', 'eicon-device-tablet', 'eicon-device-mobile'
    ],
    Controls: [
      'eicon-plus', 'eicon-close', 'eicon-edit', 'eicon-clone', 'eicon-trash', 'eicon-settings', 'eicon-search',
      'eicon-favorite', 'eicon-check-circle', 'eicon-preview', 'eicon-zoom-in', 'eicon-save', 'eicon-save-o',
      'eicon-folder', 'eicon-library-save', 'eicon-library-upload', 'eicon-library-download', 'eicon-file-download',
      'eicon-upload-circle-o', 'eicon-download-circle-o', 'eicon-sync', 'eicon-import-export', 'eicon-share',
      'eicon-mail', 'eicon-arrow-left', 'eicon-arrow-right', 'eicon-arrow-up', 'eicon-arrow-down', 'eicon-rtl'
    ]
  };

  const eiconList = [];
  Object.keys(EICONS_BY_CATEGORY).forEach(cat => {
    EICONS_BY_CATEGORY[cat].forEach(name => {
      eiconList.push({ name, className: name, category: cat });
    });
  });

  registerLibrary('eicons', {
    label: 'Embroidery Icons',
    prefix: '',
    version: '3.0.0',
    builtin: true,
    icons: eiconList
  });

  global.EmbroideryIcons = {
    registerLibrary,
    unregisterLibrary,
    registerIcons,
    getLibraries,
    getLibrary,
    getCategories,
    getAllIcons,
    findIcon,
    getRecentIcons,
    addRecentIcon,
    getCustomStylesheetUrls,
    setPickerHandler,
    openPicker
  };
})(window);
