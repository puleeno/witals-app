/* Embroidery Banner Slider — Master Slider-inspired Standalone Frontend Runtime
   Zero editor dependencies. Runs identically in Canvas, Preview, Exported HTML,
   or any external frontend site. Exposes window.EmbroideryBannerSlider. */
(function (root) {
  'use strict';

  const PHOTO_LIBRARY = [
    { label: 'Architecture', url: '/assets/images/ms-architecture.jpg' },
    { label: 'Studio Desk', url: '/assets/images/ms-workspace.jpg' },
    { label: 'Still Life', url: '/assets/images/ms-product-studio.jpg' },
    { label: 'Alpine Peaks', url: '/assets/images/ms-mountain-horizon.jpg' }
  ];

  const DISPLAY_MODES = [
    { id: 'fullwidth', label: 'Full Width', desc: 'Edge-to-edge photo banner' },
    { id: 'boxed', label: 'Boxed', desc: 'Centered 1140px gallery frame' },
    { id: 'split', label: 'Split Screen', desc: '50/50 photo and matte panel' },
    { id: 'coverflow', label: 'Partial View', desc: 'Center hero with side peeks' },
    { id: 'multi', label: 'Multi Carousel', desc: '2–3 photo cards side by side' },
    { id: 'hero-fullscreen', label: 'Fullscreen Hero', desc: 'Viewport-height showcase' }
  ];

  const SLIDE_STYLES = [
    { id: 'overlay', label: 'Classic Photo', desc: 'Clean caption over soft scrim' },
    { id: 'boxed-bottom', label: 'Caption Bar', desc: 'Master Slider bottom info strip' },
    { id: 'glass-card', label: 'Editorial Card', desc: 'Crisp solid white magazine card' },
    { id: 'split-left', label: 'Split Left', desc: 'Dark panel left, photo right' },
    { id: 'split-right', label: 'Split Right', desc: 'Photo left, dark panel right' },
    { id: 'minimal-center', label: 'Minimal Center', desc: 'Centered quiet typography' },
    { id: 'kinetic-frame', label: 'Hairline Frame', desc: 'Editorial inner border & box' }
  ];

  const TRANSITIONS = [
    { id: 'slide', label: 'Slide', desc: 'Classic horizontal push' },
    { id: 'fade', label: 'Fade', desc: 'Soft photographic crossfade' },
    { id: 'zoom', label: 'Zoom', desc: 'Lens scale-in settle' },
    { id: 'ken-burns', label: 'Ken Burns', desc: 'Slow cinema pan & zoom' },
    { id: 'flip', label: '3D Flip', desc: 'Perspective card rotation' },
    { id: 'cube', label: '3D Cube', desc: 'Spatial cube face turn' },
    { id: 'parallax', label: 'Parallax', desc: 'Layered depth photo shift' },
    { id: 'blur-fade', label: 'Focus Fade', desc: 'Aperture blur dissolve' },
    { id: 'vertical', label: 'Vertical', desc: 'Up/down vertical deck' }
  ];

  const ARROW_STYLES = [
    { id: 'minimal', label: 'Thin Hairline' },
    { id: 'square', label: 'Sharp Box' },
    { id: 'circle', label: 'Ring Circle' },
    { id: 'pill', label: 'Pill' }
  ];

  const PAGINATION_STYLES = [
    { id: 'thumbnails', label: 'Thumbnails' },
    { id: 'bars', label: 'Line Bars' },
    { id: 'dots', label: 'Ring Dots' },
    { id: 'numbers', label: 'Numbers' },
    { id: 'progress', label: 'Progress Line' }
  ];

  const TIMER_STYLES = [
    { id: 'circle', label: 'Ring Timer' },
    { id: 'bar', label: 'Bottom Bar' },
    { id: 'none', label: 'Hidden' }
  ];

  const PRESETS = {
    'ms-classic': {
      label: 'Classic Hero',
      desc: 'Full-bleed photography, hairline arrows & ring timer',
      previewImage: '/assets/images/ms-architecture.jpg',
      config: {
        display_mode: 'fullwidth',
        slide_style: 'overlay',
        transition: 'ken-burns',
        transition_speed: 850,
        height: 480,
        border_radius: 0,
        skin: 'dark',
        arrow_style: 'minimal',
        pagination_style: 'bars',
        timer_style: 'circle',
        thumb_position: 'below',
        show_progress_bar: false,
        show_counter: true
      }
    },
    'ms-gallery': {
      label: 'Thumb Gallery',
      desc: 'Master Slider classic strip with active pointer',
      previewImage: '/assets/images/ms-workspace.jpg',
      config: {
        display_mode: 'boxed',
        slide_style: 'boxed-bottom',
        transition: 'fade',
        transition_speed: 650,
        height: 440,
        border_radius: 0,
        skin: 'dark',
        arrow_style: 'square',
        pagination_style: 'thumbnails',
        timer_style: 'circle',
        thumb_position: 'below',
        show_progress_bar: false,
        show_counter: true
      }
    },
    'ms-editorial': {
      label: 'Editorial Frame',
      desc: 'Inner hairline border with solid white magazine card',
      previewImage: '/assets/images/ms-product-studio.jpg',
      config: {
        display_mode: 'boxed',
        slide_style: 'glass-card',
        transition: 'blur-fade',
        transition_speed: 750,
        height: 450,
        border_radius: 0,
        skin: 'dark',
        arrow_style: 'minimal',
        pagination_style: 'progress',
        timer_style: 'bar',
        thumb_position: 'below',
        show_progress_bar: true,
        show_counter: true
      }
    },
    'ms-split': {
      label: 'Product Split',
      desc: '50/50 crisp photography & solid matte panel',
      previewImage: '/assets/images/ms-product-studio.jpg',
      config: {
        display_mode: 'boxed',
        slide_style: 'split-left',
        transition: 'slide',
        transition_speed: 650,
        height: 440,
        border_radius: 0,
        skin: 'dark',
        arrow_style: 'square',
        pagination_style: 'bars',
        timer_style: 'circle',
        thumb_position: 'below',
        show_progress_bar: false,
        show_counter: false
      }
    },
    'ms-partial': {
      label: 'Partial View',
      desc: 'Center focal photo with adjacent peeks',
      previewImage: '/assets/images/ms-mountain-horizon.jpg',
      config: {
        display_mode: 'coverflow',
        slide_style: 'boxed-bottom',
        transition: 'slide',
        transition_speed: 650,
        height: 420,
        border_radius: 0,
        skin: 'dark',
        arrow_style: 'circle',
        pagination_style: 'dots',
        timer_style: 'none',
        thumb_position: 'below',
        show_progress_bar: false,
        show_counter: false
      }
    },
    'ms-carousel': {
      label: 'Portfolio Strip',
      desc: 'Multi-photo editorial row with thumbnail strip',
      previewImage: '/assets/images/ms-architecture.jpg',
      config: {
        display_mode: 'multi',
        slide_style: 'boxed-bottom',
        transition: 'slide',
        transition_speed: 550,
        height: 360,
        border_radius: 0,
        gap: 14,
        slides_per_view: 2,
        skin: 'dark',
        arrow_style: 'square',
        pagination_style: 'numbers',
        timer_style: 'none',
        thumb_position: 'below',
        show_progress_bar: false,
        show_counter: false
      }
    }
  };

  function makeDefaultSlides() {
    return [
      {
        id: 'sl_1',
        badge: 'Architecture',
        title: 'Spaces Shaped by Natural Light',
        subtitle: 'Full-bleed photography with balanced dark scrims, hairline navigation, and layered editorial typography inspired by Master Slider.',
        cta_text: 'Explore Projects',
        cta_link: '#features',
        secondary_text: 'Studio Info',
        secondary_link: '#',
        bg_type: 'image',
        bg_color: '#1c1d21',
        bg_gradient: '',
        bg_image: '/assets/images/ms-architecture.jpg',
        overlay_color: 'rgba(14, 16, 20, 0.34)',
        text_color: '#ffffff',
        accent_color: '#B7084E',
        align: 'left',
        vertical_align: 'center',
        content_animation: 'fadeUp'
      },
      {
        id: 'sl_2',
        badge: 'Creative Process',
        title: 'Crafted Tools for Modern Studios',
        subtitle: 'Switch seamlessly between classic hairline arrows, ring autoplay timer, bottom caption bars, and pointer thumbnail strips.',
        cta_text: 'View Process',
        cta_link: '#',
        secondary_text: '',
        secondary_link: '',
        bg_type: 'image',
        bg_color: '#1c1d21',
        bg_gradient: '',
        bg_image: '/assets/images/ms-workspace.jpg',
        overlay_color: 'rgba(14, 16, 20, 0.36)',
        text_color: '#ffffff',
        accent_color: '#B7084E',
        align: 'left',
        vertical_align: 'center',
        content_animation: 'fadeLeft'
      },
      {
        id: 'sl_3',
        badge: 'Collection 2026',
        title: 'Timeless Material & Form',
        subtitle: 'Solid matte backgrounds and sharp photography keep focus on your products without distracting neon gradients.',
        cta_text: 'Shop Lookbook',
        cta_link: '#',
        secondary_text: 'Details',
        secondary_link: '#',
        bg_type: 'image',
        bg_color: '#1c1d21',
        bg_gradient: '',
        bg_image: '/assets/images/ms-product-studio.jpg',
        overlay_color: 'rgba(14, 16, 20, 0.24)',
        text_color: '#ffffff',
        accent_color: '#c29b61',
        align: 'right',
        vertical_align: 'center',
        content_animation: 'zoomIn'
      },
      {
        id: 'sl_4',
        badge: 'Journal',
        title: 'Across High Alpine Horizons',
        subtitle: 'Pair Ken Burns cinema motion, crossfade, or parallax transitions with a decoupled frontend runtime built for speed.',
        cta_text: 'Read Story',
        cta_link: '#',
        secondary_text: '',
        secondary_link: '',
        bg_type: 'image',
        bg_color: '#1c1d21',
        bg_gradient: '',
        bg_image: '/assets/images/ms-mountain-horizon.jpg',
        overlay_color: 'rgba(14, 16, 20, 0.30)',
        text_color: '#ffffff',
        accent_color: '#B7084E',
        align: 'center',
        vertical_align: 'center',
        content_animation: 'fadeUp'
      }
    ];
  }

  const DEFAULT_SETTINGS = {
    preset: 'ms-classic',
    display_mode: 'fullwidth',
    slide_style: 'overlay',
    transition: 'ken-burns',
    transition_speed: 800,
    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
    height: 480,
    border_radius: 0,
    gap: 14,
    slides_per_view: 2,
    skin: 'dark',
    autoplay: true,
    autoplay_speed: 5500,
    pause_on_hover: true,
    loop: true,
    swipe: true,
    keyboard: true,
    show_arrows: true,
    arrow_style: 'minimal',
    show_dots: true,
    pagination_style: 'thumbnails',
    thumb_position: 'below',
    timer_style: 'circle',
    show_counter: true,
    show_progress_bar: false,
    slides: makeDefaultSlides()
  };

  function escHtml(str) {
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

  function safeBgValue(slide) {
    const type = slide.bg_type || (slide.bg_image ? 'image' : slide.bg_gradient ? 'gradient' : 'color');
    if (type === 'image' && slide.bg_image) {
      const u = safeUrl(slide.bg_image);
      if (u !== '#') return `background-image:url('${escHtml(u)}');background-color:${escHtml(slide.bg_color || '#1c1d21')};`;
    }
    if (type === 'gradient' && slide.bg_gradient) {
      const g = String(slide.bg_gradient).trim();
      if (!/url\s*\(|javascript:|expression\s*\(/i.test(g)) {
        return `background:${escHtml(g)};`;
      }
    }
    return `background-color:${escHtml(slide.bg_color || '#1c1d21')};`;
  }

  function normalizeSlide(raw, idx) {
    const s = raw && typeof raw === 'object' ? raw : {};
    const inferredType = ['image', 'color', 'gradient'].includes(s.bg_type)
      ? s.bg_type
      : (s.bg_image ? 'image' : (s.bg_gradient ? 'gradient' : 'color'));
    return {
      id: String(s.id || `sl_${idx + 1}`),
      badge: String(s.badge ?? ''),
      title: String(s.title ?? `Slide ${idx + 1}`),
      subtitle: String(s.subtitle ?? ''),
      cta_text: String(s.cta_text ?? ''),
      cta_link: String(s.cta_link ?? '#'),
      secondary_text: String(s.secondary_text ?? ''),
      secondary_link: String(s.secondary_link ?? '#'),
      bg_type: inferredType,
      bg_color: String(s.bg_color || '#1c1d21'),
      bg_gradient: String(s.bg_gradient || ''),
      bg_image: String(s.bg_image || ''),
      overlay_color: String(s.overlay_color || 'rgba(14, 16, 20, 0.34)'),
      text_color: String(s.text_color || '#ffffff'),
      accent_color: String(s.accent_color || '#B7084E'),
      align: ['left', 'center', 'right'].includes(s.align) ? s.align : 'left',
      vertical_align: ['top', 'center', 'bottom'].includes(s.vertical_align) ? s.vertical_align : 'center',
      content_animation: ['fadeUp', 'fadeLeft', 'zoomIn', 'slideUp', 'none'].includes(s.content_animation) ? s.content_animation : 'fadeUp'
    };
  }

  function normalizeSettings(raw) {
    const src = raw && typeof raw === 'object' ? raw : {};
    const slides = Array.isArray(src.slides) && src.slides.length
      ? src.slides.map(normalizeSlide)
      : makeDefaultSlides();
    const timerStyle = TIMER_STYLES.some(t => t.id === src.timer_style)
      ? src.timer_style
      : (src.show_progress_bar ? 'bar' : DEFAULT_SETTINGS.timer_style);
    return {
      preset: String(src.preset || DEFAULT_SETTINGS.preset),
      display_mode: DISPLAY_MODES.some(m => m.id === src.display_mode) ? src.display_mode : DEFAULT_SETTINGS.display_mode,
      slide_style: SLIDE_STYLES.some(st => st.id === src.slide_style) ? src.slide_style : DEFAULT_SETTINGS.slide_style,
      transition: TRANSITIONS.some(t => t.id === src.transition) ? src.transition : DEFAULT_SETTINGS.transition,
      transition_speed: Math.max(150, Math.min(2500, Number(src.transition_speed) || DEFAULT_SETTINGS.transition_speed)),
      easing: String(src.easing || DEFAULT_SETTINGS.easing),
      height: Math.max(240, Math.min(840, Number(src.height) || DEFAULT_SETTINGS.height)),
      border_radius: Math.max(0, Math.min(24, Number(src.border_radius ?? DEFAULT_SETTINGS.border_radius))),
      gap: Math.max(0, Math.min(48, Number(src.gap ?? DEFAULT_SETTINGS.gap))),
      slides_per_view: Math.max(1, Math.min(4, Number(src.slides_per_view) || DEFAULT_SETTINGS.slides_per_view)),
      skin: src.skin === 'light' ? 'light' : 'dark',
      autoplay: src.autoplay !== undefined ? Boolean(src.autoplay) : DEFAULT_SETTINGS.autoplay,
      autoplay_speed: Math.max(1500, Math.min(15000, Number(src.autoplay_speed) || DEFAULT_SETTINGS.autoplay_speed)),
      pause_on_hover: src.pause_on_hover !== undefined ? Boolean(src.pause_on_hover) : DEFAULT_SETTINGS.pause_on_hover,
      loop: src.loop !== undefined ? Boolean(src.loop) : DEFAULT_SETTINGS.loop,
      swipe: src.swipe !== undefined ? Boolean(src.swipe) : DEFAULT_SETTINGS.swipe,
      keyboard: src.keyboard !== undefined ? Boolean(src.keyboard) : DEFAULT_SETTINGS.keyboard,
      show_arrows: src.show_arrows !== undefined ? Boolean(src.show_arrows) : DEFAULT_SETTINGS.show_arrows,
      arrow_style: ARROW_STYLES.some(a => a.id === src.arrow_style) ? src.arrow_style : DEFAULT_SETTINGS.arrow_style,
      show_dots: src.show_dots !== undefined ? Boolean(src.show_dots) : DEFAULT_SETTINGS.show_dots,
      pagination_style: PAGINATION_STYLES.some(p => p.id === src.pagination_style) ? src.pagination_style : DEFAULT_SETTINGS.pagination_style,
      thumb_position: src.thumb_position === 'overlay' ? 'overlay' : 'below',
      timer_style: timerStyle,
      show_counter: src.show_counter !== undefined ? Boolean(src.show_counter) : DEFAULT_SETTINGS.show_counter,
      show_progress_bar: timerStyle === 'bar',
      slides
    };
  }

  function formatCounter(idx, total) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(idx + 1)} / ${pad(total)}`;
  }

  function arrowSvg(dir, style) {
    if (style === 'minimal') {
      return dir === 'prev'
        ? '<svg viewBox="0 0 28 48" aria-hidden="true"><polyline points="22,4 6,24 22,44"></polyline></svg>'
        : '<svg viewBox="0 0 28 48" aria-hidden="true"><polyline points="6,4 22,24 6,44"></polyline></svg>';
    }
    return dir === 'prev'
      ? '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15,5 8,12 15,19"></polyline></svg>'
      : '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9,5 16,12 9,19"></polyline></svg>';
  }

  function renderMarkup(rawSettings, options) {
    const cfg = normalizeSettings(rawSettings);
    const opts = options || {};
    const total = cfg.slides.length;
    const activeIdx = Math.max(0, Math.min(total - 1, Number(opts.initialIndex) || 0));
    const isSplitLayout = cfg.display_mode === 'split' || cfg.slide_style === 'split-left' || cfg.slide_style === 'split-right';
    const effectiveTrans = (cfg.display_mode === 'multi' || cfg.display_mode === 'coverflow') ? 'slide' : cfg.transition;
    const primaryAccent = cfg.slides[activeIdx]?.accent_color || '#B7084E';

    const classes = [
      'ebs-slider',
      `ebs-mode-${cfg.display_mode}`,
      `ebs-style-${cfg.slide_style}`,
      `ebs-trans-${effectiveTrans}`,
      `ebs-arrows-${cfg.arrow_style}`,
      `ebs-skin-${cfg.skin}`
    ];

    const styleVars = [
      `--ebs-height:${cfg.height}px`,
      `--ebs-radius:${cfg.border_radius}px`,
      `--ebs-speed:${cfg.transition_speed}ms`,
      `--ebs-ease:${escHtml(cfg.easing)}`,
      `--ebs-gap:${cfg.gap}px`,
      `--ebs-per-view:${cfg.slides_per_view}`,
      `--ebs-accent:${escHtml(primaryAccent)}`
    ].join(';');

    const slidesHtml = cfg.slides.map((sl, i) => {
      const animCls = sl.content_animation && sl.content_animation !== 'none' ? `ebs-anim-${sl.content_animation}` : '';
      const bgStyle = safeBgValue(sl);
      const isAct = i === activeIdx ? 'is-active' : '';
      const slideVars = `--slide-accent:${escHtml(sl.accent_color || '#B7084E')};color:${escHtml(sl.text_color || '#ffffff')};`;
      const contentHtml = `<div class="ebs-slide-inner">
        <div class="ebs-content">
          ${sl.badge ? `<span class="ebs-badge ${animCls}">${escHtml(sl.badge)}</span>` : ''}
          ${sl.title ? `<h2 class="ebs-title ${animCls}">${escHtml(sl.title)}</h2>` : ''}
          ${sl.subtitle ? `<p class="ebs-subtitle ${animCls}">${escHtml(sl.subtitle)}</p>` : ''}
          ${(sl.cta_text || sl.secondary_text) ? `<div class="ebs-actions ${animCls}">
            ${sl.cta_text ? `<a class="ebs-btn ebs-btn-primary" href="${escHtml(safeUrl(sl.cta_link))}">${escHtml(sl.cta_text)}</a>` : ''}
            ${sl.secondary_text ? `<a class="ebs-btn ebs-btn-secondary" href="${escHtml(safeUrl(sl.secondary_link))}">${escHtml(sl.secondary_text)}</a>` : ''}
          </div>` : ''}
        </div>
      </div>`;

      if (isSplitLayout) {
        return `<article class="ebs-slide ebs-align-${sl.align} ebs-valign-${sl.vertical_align} ${isAct}" data-ebs-slide="${i}" style="${slideVars}">
          ${contentHtml}
          <div class="ebs-slide-visual" style="${bgStyle}">
            <div class="ebs-slide-overlay" style="background:${escHtml(sl.overlay_color || 'transparent')};"></div>
          </div>
        </article>`;
      }

      return `<article class="ebs-slide ebs-align-${sl.align} ebs-valign-${sl.vertical_align} ${isAct}" data-ebs-slide="${i}" style="${slideVars}">
        <div class="ebs-slide-bg" style="${bgStyle}"></div>
        <div class="ebs-slide-overlay" style="background:${escHtml(sl.overlay_color || 'rgba(14,16,20,0.34)')};"></div>
        ${contentHtml}
      </article>`;
    }).join('');

    let paginationHtml = '';
    if (cfg.show_dots && total > 1 && cfg.pagination_style !== 'thumbnails') {
      if (cfg.pagination_style === 'progress') {
        const pct = Math.round(((activeIdx + 1) / total) * 100);
        paginationHtml = `<div class="ebs-pagination ebs-pag-progress" data-ebs-pagination>
          <div class="ebs-pag-track-fill" style="width:${pct}%;"></div>
        </div>`;
      } else {
        const dots = cfg.slides.map((_, i) =>
          `<button type="button" class="ebs-dot ${i === activeIdx ? 'is-active' : ''}" data-ebs-goto="${i}" aria-label="Go to slide ${i + 1}">${cfg.pagination_style === 'numbers' ? i + 1 : ''}</button>`
        ).join('');
        paginationHtml = `<div class="ebs-pagination ebs-pag-${cfg.pagination_style}" data-ebs-pagination>${dots}</div>`;
      }
    }

    const thumbsHtml = (cfg.show_dots && cfg.pagination_style === 'thumbnails' && total > 1)
      ? `<div class="ebs-thumbs ${cfg.thumb_position === 'overlay' ? 'ebs-thumbs-overlay' : ''}" data-ebs-thumbs>${cfg.slides.map((sl, i) =>
          `<button type="button" class="ebs-thumb ${i === activeIdx ? 'is-active' : ''}" data-ebs-goto="${i}" aria-label="Select slide ${i + 1}">
            <span class="ebs-thumb-img" style="${safeBgValue(sl)}"></span>
            <span class="ebs-thumb-label">${escHtml(sl.badge || sl.title || `Slide ${i + 1}`)}</span>
          </button>`
        ).join('')}</div>`
      : '';

    const ringTimerHtml = (cfg.timer_style === 'circle' && total > 1)
      ? `<svg class="ebs-timer-ring" viewBox="0 0 28 28" aria-hidden="true">
          <circle class="ebs-timer-ring-bg" cx="14" cy="14" r="12"></circle>
          <circle class="ebs-timer-ring-fg" data-ebs-ring cx="14" cy="14" r="12"></circle>
        </svg>`
      : '';

    const configAttr = escHtml(JSON.stringify({
      display_mode: cfg.display_mode,
      slide_style: cfg.slide_style,
      transition: cfg.transition,
      transition_speed: cfg.transition_speed,
      autoplay: cfg.autoplay,
      autoplay_speed: cfg.autoplay_speed,
      pause_on_hover: cfg.pause_on_hover,
      loop: cfg.loop,
      swipe: cfg.swipe,
      keyboard: cfg.keyboard,
      slides_per_view: cfg.slides_per_view,
      gap: cfg.gap,
      pagination_style: cfg.pagination_style,
      timer_style: cfg.timer_style,
      show_counter: cfg.show_counter,
      initialIndex: activeIdx
    }));

    return `<div class="${classes.join(' ')}" style="${styleVars}" tabindex="0" data-ebs-slider data-ebs-id="${escHtml(opts.id || '')}" data-ebs-config="${configAttr}">
      <div class="ebs-viewport">
        <div class="ebs-track" data-ebs-track>${slidesHtml}</div>
        ${cfg.show_counter && total > 1 ? `<div class="ebs-counter" data-ebs-counter>${formatCounter(activeIdx, total)}</div>` : ''}
        ${ringTimerHtml}
        ${cfg.show_arrows && total > 1 ? `
          <button type="button" class="ebs-arrow ebs-prev" data-ebs-prev aria-label="Previous slide">${arrowSvg('prev', cfg.arrow_style)}</button>
          <button type="button" class="ebs-arrow ebs-next" data-ebs-next aria-label="Next slide">${arrowSvg('next', cfg.arrow_style)}</button>
        ` : ''}
        ${paginationHtml}
        ${cfg.thumb_position === 'overlay' ? thumbsHtml : ''}
        ${cfg.timer_style === 'bar' && total > 1 ? `<div class="ebs-progress-wrap"><div class="ebs-progress-fill" data-ebs-progress></div></div>` : ''}
      </div>
      ${cfg.thumb_position !== 'overlay' ? thumbsHtml : ''}
    </div>`;
  }

  const RING_CIRCUMFERENCE = 2 * Math.PI * 12; // ~75.4
  const instances = new WeakMap();

  function init(el, options) {
    if (!el) return null;
    if (instances.has(el)) instances.get(el).destroy();

    let parsed = {};
    try { parsed = JSON.parse(el.getAttribute('data-ebs-config') || '{}'); } catch (_) { parsed = {}; }
    const opts = Object.assign({}, parsed, options || {});
    const track = el.querySelector('[data-ebs-track]');
    const slides = Array.from(el.querySelectorAll('[data-ebs-slide]'));
    const total = slides.length;
    if (!track || total === 0) return null;

    const prevBtn = el.querySelector('[data-ebs-prev]');
    const nextBtn = el.querySelector('[data-ebs-next]');
    const counterEl = el.querySelector('[data-ebs-counter]');
    const progressEl = el.querySelector('[data-ebs-progress]');
    const ringEl = el.querySelector('[data-ebs-ring]');
    const pagProgressFill = el.querySelector('.ebs-pag-track-fill');
    const dotBtns = Array.from(el.querySelectorAll('[data-ebs-goto]'));

    const isMulti = opts.display_mode === 'multi';
    const isCoverflow = opts.display_mode === 'coverflow';
    const isTrackSlide = isMulti || (!isCoverflow && (opts.transition === 'slide' || opts.transition === 'parallax' || opts.transition === 'vertical'));
    const isVertical = !isMulti && !isCoverflow && opts.transition === 'vertical';

    let current = Math.max(0, Math.min(total - 1, Number(opts.initialIndex) || 0));
    let timer = null;
    let progressTimer = null;
    let progressStart = 0;
    let paused = false;
    let autoplayEnabled = Boolean(opts.autoplay) && total > 1;
    let destroyed = false;

    function getPerView() {
      if (!isMulti) return 1;
      const w = el.clientWidth || 1000;
      const desired = Math.max(1, Number(opts.slides_per_view) || 2);
      if (w <= 480) return 1;
      if (w <= 768) return Math.min(desired, 2);
      return Math.min(desired, total);
    }

    function getMaxIndex() {
      const pv = getPerView();
      return isMulti ? Math.max(0, total - pv) : total - 1;
    }

    function setProgressVisual(pct) {
      if (progressEl) progressEl.style.width = `${pct}%`;
      if (ringEl) ringEl.style.strokeDashoffset = `${RING_CIRCUMFERENCE * (1 - pct / 100)}`;
    }

    function updateClassesAndTransform() {
      const maxIdx = getMaxIndex();
      if (current > maxIdx) current = maxIdx;
      const prevIdx = (current - 1 + total) % total;
      const nextIdx = (current + 1) % total;

      slides.forEach((sl, i) => {
        sl.classList.toggle('is-active', i === current);
        sl.classList.toggle('is-prev', i === prevIdx && i !== current);
        sl.classList.toggle('is-next', i === nextIdx && i !== current);
      });

      const activeAccent = slides[current]?.style.getPropertyValue('--slide-accent');
      if (activeAccent) el.style.setProperty('--ebs-accent', activeAccent);

      if (isTrackSlide) {
        if (isVertical) {
          track.style.transform = `translate3d(0, -${current * 100}%, 0)`;
        } else if (isMulti) {
          const pv = getPerView();
          const gap = Number(opts.gap) || 0;
          const pct = (100 / pv) * current;
          const gapOffset = (gap / pv) * current;
          track.style.transform = `translate3d(calc(-${pct}% - ${gapOffset}px), 0, 0)`;
        } else {
          track.style.transform = `translate3d(-${current * 100}%, 0, 0)`;
        }
      } else {
        track.style.transform = '';
      }

      dotBtns.forEach(btn => {
        btn.classList.toggle('is-active', Number(btn.getAttribute('data-ebs-goto')) === current);
      });

      if (counterEl) counterEl.textContent = formatCounter(current, total);
      if (pagProgressFill) pagProgressFill.style.width = `${Math.round(((current + 1) / total) * 100)}%`;

      if (typeof opts.onSlideChange === 'function') opts.onSlideChange(current);
    }

    function clearTimers() {
      if (timer) { clearTimeout(timer); timer = null; }
      if (progressTimer) { clearInterval(progressTimer); progressTimer = null; }
    }

    function startProgress() {
      clearTimers();
      if (!autoplayEnabled || paused || destroyed) {
        setProgressVisual(0);
        return;
      }
      const duration = Math.max(1500, Number(opts.autoplay_speed) || 5500);
      progressStart = Date.now();
      setProgressVisual(0);
      if (progressEl || ringEl) {
        progressTimer = setInterval(() => {
          const pct = Math.min(100, ((Date.now() - progressStart) / duration) * 100);
          setProgressVisual(pct);
        }, 50);
      }
      timer = setTimeout(() => { next(); }, duration);
    }

    function goTo(idx) {
      if (destroyed) return;
      const maxIdx = getMaxIndex();
      let nextIdx = idx;
      if (opts.loop !== false) {
        if (nextIdx > maxIdx) nextIdx = 0;
        if (nextIdx < 0) nextIdx = maxIdx;
      } else {
        nextIdx = Math.max(0, Math.min(maxIdx, nextIdx));
      }
      current = nextIdx;
      updateClassesAndTransform();
      startProgress();
    }

    function next() { goTo(current + 1); }
    function prev() { goTo(current - 1); }

    const onPrev = (e) => { e.stopPropagation(); prev(); };
    const onNext = (e) => { e.stopPropagation(); next(); };
    const onDot = (e) => { e.stopPropagation(); goTo(Number(e.currentTarget.getAttribute('data-ebs-goto'))); };
    const onEnter = () => { if (opts.pause_on_hover !== false) { paused = true; clearTimers(); } };
    const onLeave = () => { if (opts.pause_on_hover !== false && paused) { paused = false; startProgress(); } };
    const onKey = (e) => {
      if (opts.keyboard === false) return;
      if (e.key === 'ArrowRight' || (isVertical && e.key === 'ArrowDown')) { e.preventDefault(); next(); }
      else if (e.key === 'ArrowLeft' || (isVertical && e.key === 'ArrowUp')) { e.preventDefault(); prev(); }
    };
    const onResize = () => updateClassesAndTransform();

    let startX = 0, startY = 0, dragging = false;
    const onPointerDown = (e) => {
      if (opts.swipe === false || e.target.closest('a, button')) return;
      dragging = true; startX = e.clientX; startY = e.clientY;
    };
    const onPointerUp = (e) => {
      if (!dragging) return;
      dragging = false;
      const dx = e.clientX - startX;
      const dy = e.clientY - startY;
      if (isVertical && Math.abs(dy) > 45 && Math.abs(dy) > Math.abs(dx)) dy < 0 ? next() : prev();
      else if (!isVertical && Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) dx < 0 ? next() : prev();
    };

    if (prevBtn) prevBtn.addEventListener('click', onPrev);
    if (nextBtn) nextBtn.addEventListener('click', onNext);
    dotBtns.forEach(b => b.addEventListener('click', onDot));
    el.addEventListener('mouseenter', onEnter);
    el.addEventListener('mouseleave', onLeave);
    el.addEventListener('keydown', onKey);
    el.addEventListener('pointerdown', onPointerDown);
    el.addEventListener('pointerup', onPointerUp);
    window.addEventListener('resize', onResize);

    updateClassesAndTransform();
    startProgress();

    const api = {
      goTo,
      next,
      prev,
      getIndex: () => current,
      setAutoplay: (flag) => { autoplayEnabled = Boolean(flag) && total > 1; startProgress(); },
      replayTransition: () => {
        const prevIdx = current;
        const temp = (prevIdx + 1) % total;
        if (temp === prevIdx) return;
        current = temp;
        updateClassesAndTransform();
        setTimeout(() => {
          if (destroyed) return;
          current = prevIdx;
          updateClassesAndTransform();
          startProgress();
        }, 60);
      },
      destroy: () => {
        destroyed = true;
        clearTimers();
        if (prevBtn) prevBtn.removeEventListener('click', onPrev);
        if (nextBtn) nextBtn.removeEventListener('click', onNext);
        dotBtns.forEach(b => b.removeEventListener('click', onDot));
        el.removeEventListener('mouseenter', onEnter);
        el.removeEventListener('mouseleave', onLeave);
        el.removeEventListener('keydown', onKey);
        el.removeEventListener('pointerdown', onPointerDown);
        el.removeEventListener('pointerup', onPointerUp);
        window.removeEventListener('resize', onResize);
        instances.delete(el);
      }
    };

    instances.set(el, api);
    return api;
  }

  function initAll(scope, options) {
    const container = scope || document;
    const list = [];
    container.querySelectorAll('[data-ebs-slider]').forEach(node => {
      const opts = typeof options === 'function' ? options(node) : options;
      const inst = init(node, opts);
      if (inst) list.push(inst);
    });
    return list;
  }

  function destroyAll(scope) {
    (scope || document).querySelectorAll('[data-ebs-slider]').forEach(node => {
      if (instances.has(node)) instances.get(node).destroy();
    });
  }

  function generateEmbedSnippet(rawSettings) {
    const cfg = normalizeSettings(rawSettings);
    const markup = renderMarkup(cfg);
    return [
      '<!-- 1. Include standalone Banner Slider frontend assets -->',
      '<link rel="stylesheet" href="/banner-slider.css" />',
      '',
      '<!-- 2. Slider Markup (SSR-ready) -->',
      markup,
      '',
      '<!-- 3. Initialize Frontend Runtime -->',
      '<script src="/banner-slider.js"></script>',
      '<script>',
      '  document.addEventListener("DOMContentLoaded", function () {',
      '    window.EmbroideryBannerSlider.initAll();',
      '  });',
      '</script>'
    ].join('\n');
  }

  root.EmbroideryBannerSlider = {
    PHOTO_LIBRARY,
    DISPLAY_MODES,
    SLIDE_STYLES,
    TRANSITIONS,
    ARROW_STYLES,
    PAGINATION_STYLES,
    TIMER_STYLES,
    PRESETS,
    DEFAULT_SETTINGS,
    makeDefaultSlides,
    normalizeSettings,
    normalizeSlide,
    renderMarkup,
    init,
    initAll,
    destroyAll,
    generateEmbedSnippet
  };
})(typeof window !== 'undefined' ? window : this);
