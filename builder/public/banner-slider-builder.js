/* Embroidery Banner Slider Builder — Dedicated Studio Module
   Master Slider-inspired editing studio, separated from the frontend runtime (banner-slider.js).
   Uses window.EmbroideryBannerSlider solely to render & preview the live slider. */
(function (root) {
  'use strict';

  const SUBTLE_GRADIENT_SWATCHES = [
    'linear-gradient(135deg, #1b1e24 0%, #323742 100%)',
    'linear-gradient(135deg, #27272a 0%, #4b5563 100%)',
    'linear-gradient(135deg, #1e293b 0%, #334155 100%)',
    'linear-gradient(135deg, #292524 0%, #57534e 100%)'
  ];

  const SCRIM_PRESETS = [
    { label: 'None', value: 'rgba(0, 0, 0, 0)' },
    { label: 'Light', value: 'rgba(14, 16, 20, 0.22)' },
    { label: 'Medium', value: 'rgba(14, 16, 20, 0.40)' },
    { label: 'Dark', value: 'rgba(14, 16, 20, 0.58)' },
    { label: 'White', value: 'rgba(255, 255, 255, 0.30)' }
  ];

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function copyText(text, btn) {
    const done = () => {
      if (!btn) return;
      const orig = btn.innerHTML;
      btn.innerHTML = '<i class="fa fa-check"></i> Copied';
      setTimeout(() => { btn.innerHTML = orig; }, 1400);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
    } else {
      fallbackCopy(text, done);
    }
  }

  function fallbackCopy(text, cb) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (_) {}
    ta.remove();
    cb();
  }

  function open(options) {
    const BS = root.EmbroideryBannerSlider;
    if (!BS) return;

    const opts = options || {};
    const photos = Array.isArray(BS.PHOTO_LIBRARY) ? BS.PHOTO_LIBRARY : [];
    const initial = BS.normalizeSettings(clone(opts.settings || BS.DEFAULT_SETTINGS));
    let draft = clone(initial);
    let selectedSlide = 0;
    let leftTab = 'slides';
    let device = 'desktop';
    let previewAutoplay = false;
    let previewInstance = null;

    const backdrop = document.createElement('div');
    backdrop.className = 'ebsb-backdrop';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');
    backdrop.innerHTML = `
      <div class="ebsb-shell">
        <header class="ebsb-topbar">
          <div class="ebsb-brand">
            <span class="ebsb-brand-badge"><i class="fa fa-picture-o"></i></span>
            <span>Master Slider Studio</span>
            <span class="ebsb-brand-sub">Standalone Frontend</span>
          </div>
          <div class="ebsb-devices">
            <button type="button" class="ebsb-device-btn active" data-ebsb-device="desktop"><i class="fa fa-desktop"></i> Desktop</button>
            <button type="button" class="ebsb-device-btn" data-ebsb-device="tablet"><i class="fa fa-tablet"></i> Tablet</button>
            <button type="button" class="ebsb-device-btn" data-ebsb-device="mobile"><i class="fa fa-mobile"></i> Mobile</button>
          </div>
          <div class="ebsb-top-actions">
            <button type="button" class="ebsb-btn ghost" id="ebsb-toggle-play" title="Toggle Autoplay Preview"><i class="fa fa-play"></i> Autoplay</button>
            <button type="button" class="ebsb-btn ghost" id="ebsb-reset-btn" title="Reset Changes"><i class="fa fa-undo"></i> Reset</button>
            <button type="button" class="ebsb-btn" id="ebsb-cancel-btn">Cancel</button>
            <button type="button" class="ebsb-btn primary" id="ebsb-save-btn"><i class="fa fa-check"></i> Apply Slider</button>
          </div>
        </header>

        <div class="ebsb-workspace">
          <aside class="ebsb-left">
            <nav class="ebsb-tabs">
              <button type="button" class="ebsb-tab active" data-ebsb-tab="slides"><i class="fa fa-clone"></i><span>Slides</span></button>
              <button type="button" class="ebsb-tab" data-ebsb-tab="presets"><i class="fa fa-th"></i><span>Presets</span></button>
              <button type="button" class="ebsb-tab" data-ebsb-tab="layout"><i class="fa fa-th-large"></i><span>Layout</span></button>
              <button type="button" class="ebsb-tab" data-ebsb-tab="transitions"><i class="fa fa-film"></i><span>Motion</span></button>
              <button type="button" class="ebsb-tab" data-ebsb-tab="controls"><i class="fa fa-toggle-on"></i><span>Controls</span></button>
              <button type="button" class="ebsb-tab" data-ebsb-tab="code"><i class="fa fa-code"></i><span>Code</span></button>
            </nav>
            <div class="ebsb-pane" id="ebsb-left-pane"></div>
          </aside>

          <main class="ebsb-stage">
            <div class="ebsb-stage-canvas">
              <div class="ebsb-preview-frame" id="ebsb-preview-frame"></div>
            </div>
            <div class="ebsb-stage-bar">
              <div class="ebsb-slide-pills" id="ebsb-stage-pills"></div>
              <div style="display:flex;gap:6px;align-items:center;">
                <button type="button" class="ebsb-btn sm" id="ebsb-stage-prev"><i class="fa fa-chevron-left"></i></button>
                <button type="button" class="ebsb-btn sm" id="ebsb-stage-next"><i class="fa fa-chevron-right"></i></button>
                <button type="button" class="ebsb-btn sm accent" id="ebsb-replay-btn"><i class="fa fa-refresh"></i> Replay Transition</button>
              </div>
            </div>
          </main>

          <aside class="ebsb-right">
            <div class="ebsb-right-head">
              <span id="ebsb-right-title">Slide #1 Inspector</span>
              <button type="button" class="ebsb-mini-btn" id="ebsb-dup-active-slide" title="Duplicate Slide"><i class="fa fa-copy"></i></button>
            </div>
            <div class="ebsb-pane" id="ebsb-right-pane"></div>
          </aside>
        </div>
      </div>
    `;

    document.body.appendChild(backdrop);

    const leftPane = backdrop.querySelector('#ebsb-left-pane');
    const rightPane = backdrop.querySelector('#ebsb-right-pane');
    const rightTitle = backdrop.querySelector('#ebsb-right-title');
    const previewFrame = backdrop.querySelector('#ebsb-preview-frame');
    const stagePills = backdrop.querySelector('#ebsb-stage-pills');
    const playBtn = backdrop.querySelector('#ebsb-toggle-play');

    function close() {
      if (previewInstance) { previewInstance.destroy(); previewInstance = null; }
      document.removeEventListener('keydown', onEsc);
      backdrop.remove();
    }

    function onEsc(e) {
      if (e.key === 'Escape') {
        if (typeof opts.onCancel === 'function') opts.onCancel();
        close();
      }
    }
    document.addEventListener('keydown', onEsc);

    function renderPreview(keepIndex) {
      if (previewInstance) { previewInstance.destroy(); previewInstance = null; }
      const idx = Math.max(0, Math.min(draft.slides.length - 1, keepIndex !== undefined ? keepIndex : selectedSlide));
      selectedSlide = idx;
      previewFrame.className = `ebsb-preview-frame device-${device}`;
      const renderCfg = Object.assign({}, draft, { autoplay: previewAutoplay });
      previewFrame.innerHTML = BS.renderMarkup(renderCfg, { id: 'builder-preview', initialIndex: idx });
      const node = previewFrame.querySelector('[data-ebs-slider]');
      if (node) {
        previewInstance = BS.init(node, {
          autoplay: previewAutoplay,
          onSlideChange: (newIdx) => {
            if (newIdx !== selectedSlide) {
              selectedSlide = newIdx;
              updateStagePills();
              highlightSlideList();
              renderRightPane();
            }
          }
        });
      }
      updateStagePills();
    }

    function updateStagePills() {
      stagePills.innerHTML = draft.slides.map((sl, i) =>
        `<button type="button" class="ebsb-pill ${i === selectedSlide ? 'active' : ''}" data-ebsb-pill="${i}">#${i + 1}</button>`
      ).join('');
      stagePills.querySelectorAll('[data-ebsb-pill]').forEach(btn => {
        btn.addEventListener('click', () => {
          const i = Number(btn.dataset.ebsbPill);
          selectedSlide = i;
          if (previewInstance) previewInstance.goTo(i);
          updateStagePills();
          highlightSlideList();
          renderRightPane();
        });
      });
    }

    function highlightSlideList() {
      leftPane.querySelectorAll('[data-ebsb-select-slide]').forEach(el => {
        el.classList.toggle('active', Number(el.dataset.ebsbSelectSlide) === selectedSlide);
      });
    }

    function slideThumbStyle(sl) {
      if (sl.bg_type === 'image' && sl.bg_image) {
        return `background-image:url('${esc(sl.bg_image)}');background-color:${esc(sl.bg_color || '#1c1d21')};`;
      }
      if (sl.bg_type === 'gradient' && sl.bg_gradient) {
        return `background:${esc(sl.bg_gradient)};`;
      }
      return `background:${esc(sl.bg_color || '#1c1d21')};`;
    }

    function addSlide() {
      const n = draft.slides.length + 1;
      const photo = photos[(n - 1) % Math.max(1, photos.length)]?.url || '';
      draft.slides.push({
        id: `sl_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`,
        badge: `Slide ${n}`,
        title: `Editorial Headline #${n}`,
        subtitle: 'Pair crisp photography with balanced scrim contrast and animated layered text.',
        cta_text: 'Learn More',
        cta_link: '#',
        secondary_text: '',
        secondary_link: '',
        bg_type: photo ? 'image' : 'color',
        bg_color: '#1c1d21',
        bg_gradient: '',
        bg_image: photo,
        overlay_color: 'rgba(14, 16, 20, 0.34)',
        text_color: '#ffffff',
        accent_color: '#B7084E',
        align: 'left',
        vertical_align: 'center',
        content_animation: 'fadeUp'
      });
      selectedSlide = draft.slides.length - 1;
      renderLeftPane();
      renderRightPane();
      renderPreview(selectedSlide);
    }

    function duplicateSlide(idx) {
      const src = draft.slides[idx];
      if (!src) return;
      const copy = clone(src);
      copy.id = `sl_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`;
      copy.title = `${src.title} (Copy)`;
      draft.slides.splice(idx + 1, 0, copy);
      selectedSlide = idx + 1;
      renderLeftPane();
      renderRightPane();
      renderPreview(selectedSlide);
    }

    function renderLeftPane() {
      if (leftTab === 'slides') {
        leftPane.innerHTML = `
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong style="font-size:12px;color:#495157;">Slides (${draft.slides.length})</strong>
            <button type="button" class="ebsb-btn sm primary" id="ebsb-add-slide"><i class="fa fa-plus"></i> Add Slide</button>
          </div>
          ${draft.slides.map((sl, i) => `
            <div class="ebsb-slide-item ${i === selectedSlide ? 'active' : ''}" data-ebsb-select-slide="${i}">
              <div class="ebsb-slide-thumb" style="${slideThumbStyle(sl)}">
                <span class="ebsb-slide-thumb-title">${esc(sl.title || `Slide ${i + 1}`)}</span>
              </div>
              <div class="ebsb-slide-meta">
                <span>#${i + 1} &middot; ${esc(sl.bg_type)}</span>
                <div class="ebsb-mini-actions">
                  <button type="button" class="ebsb-mini-btn" data-ebsb-move="${i}:-1" title="Move Up" ${i === 0 ? 'disabled' : ''}><i class="fa fa-arrow-up"></i></button>
                  <button type="button" class="ebsb-mini-btn" data-ebsb-move="${i}:1" title="Move Down" ${i === draft.slides.length - 1 ? 'disabled' : ''}><i class="fa fa-arrow-down"></i></button>
                  <button type="button" class="ebsb-mini-btn" data-ebsb-dup="${i}" title="Duplicate"><i class="fa fa-copy"></i></button>
                  <button type="button" class="ebsb-mini-btn danger" data-ebsb-del="${i}" title="Delete" ${draft.slides.length <= 1 ? 'disabled' : ''}><i class="fa fa-trash"></i></button>
                </div>
              </div>
            </div>`).join('')}
        `;

        leftPane.querySelector('#ebsb-add-slide').addEventListener('click', addSlide);
        leftPane.querySelectorAll('[data-ebsb-select-slide]').forEach(card => {
          card.addEventListener('click', (e) => {
            if (e.target.closest('button')) return;
            selectedSlide = Number(card.dataset.ebsbSelectSlide);
            highlightSlideList();
            renderRightPane();
            if (previewInstance) previewInstance.goTo(selectedSlide);
            updateStagePills();
          });
        });
        leftPane.querySelectorAll('[data-ebsb-move]').forEach(btn => {
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const [idxStr, dirStr] = btn.dataset.ebsbMove.split(':');
            const i = Number(idxStr);
            const target = i + Number(dirStr);
            if (target < 0 || target >= draft.slides.length) return;
            const [item] = draft.slides.splice(i, 1);
            draft.slides.splice(target, 0, item);
            selectedSlide = target;
            renderLeftPane();
            renderRightPane();
            renderPreview(selectedSlide);
          });
        });
        leftPane.querySelectorAll('[data-ebsb-dup]').forEach(btn => {
          btn.addEventListener('click', (e) => { e.stopPropagation(); duplicateSlide(Number(btn.dataset.ebsbDup)); });
        });
        leftPane.querySelectorAll('[data-ebsb-del]').forEach(btn => {
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (draft.slides.length <= 1) return;
            const i = Number(btn.dataset.ebsbDel);
            draft.slides.splice(i, 1);
            selectedSlide = Math.max(0, Math.min(selectedSlide, draft.slides.length - 1));
            renderLeftPane();
            renderRightPane();
            renderPreview(selectedSlide);
          });
        });
        return;
      }

      if (leftTab === 'presets') {
        leftPane.innerHTML = `
          <div class="ebsb-sec-title">Master Slider Presets</div>
          <div class="ebsb-card-grid single">
            ${Object.entries(BS.PRESETS).map(([key, p]) => {
              const bgStyle = p.previewImage
                ? `background-image:linear-gradient(rgba(14,16,20,0.18),rgba(14,16,20,0.68)),url('${esc(p.previewImage)}');`
                : `background:#1c1d21;`;
              return `<button type="button" class="ebsb-option-card ${draft.preset === key ? 'active' : ''}" data-ebsb-preset="${esc(key)}">
                <div class="ebsb-preset-swatch" style="${bgStyle}">${esc(p.config.display_mode)} &middot; ${esc(p.config.transition)}</div>
                <div class="ebsb-opt-title">${esc(p.label)}</div>
                <div class="ebsb-opt-desc">${esc(p.desc)}</div>
              </button>`;
            }).join('')}
          </div>
        `;
        leftPane.querySelectorAll('[data-ebsb-preset]').forEach(btn => {
          btn.addEventListener('click', () => {
            const key = btn.dataset.ebsbPreset;
            const preset = BS.PRESETS[key];
            if (!preset) return;
            draft = Object.assign({}, draft, clone(preset.config), { preset: key });
            renderLeftPane();
            renderPreview(selectedSlide);
          });
        });
        return;
      }

      if (leftTab === 'layout') {
        leftPane.innerHTML = `
          <div class="ebsb-sec-title">Display Mode</div>
          <div class="ebsb-card-grid">
            ${BS.DISPLAY_MODES.map(m => `
              <button type="button" class="ebsb-option-card ${draft.display_mode === m.id ? 'active' : ''}" data-ebsb-mode="${esc(m.id)}">
                <div class="ebsb-opt-title">${esc(m.label)}</div>
                <div class="ebsb-opt-desc">${esc(m.desc)}</div>
              </button>
            `).join('')}
          </div>

          <div class="ebsb-sec-title">Slide Style</div>
          <div class="ebsb-card-grid">
            ${BS.SLIDE_STYLES.map(st => `
              <button type="button" class="ebsb-option-card ${draft.slide_style === st.id ? 'active' : ''}" data-ebsb-style="${esc(st.id)}">
                <div class="ebsb-opt-title">${esc(st.label)}</div>
                <div class="ebsb-opt-desc">${esc(st.desc)}</div>
              </button>
            `).join('')}
          </div>

          <div class="ebsb-sec-title">Dimensions</div>
          <div class="ebsb-field">
            <label class="ebsb-label"><span>Height</span></label>
            <div class="ebsb-range-row">
              <input type="range" id="ebsb-height" min="260" max="780" step="10" value="${draft.height}" />
              <span class="ebsb-range-val" id="ebsb-height-val">${draft.height}px</span>
            </div>
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label"><span>Border Radius</span></label>
            <div class="ebsb-range-row">
              <input type="range" id="ebsb-radius" min="0" max="24" step="1" value="${draft.border_radius}" />
              <span class="ebsb-range-val" id="ebsb-radius-val">${draft.border_radius}px</span>
            </div>
          </div>
          ${draft.display_mode === 'multi' ? `
            <div class="ebsb-field">
              <label class="ebsb-label"><span>Slides Per View</span></label>
              <select class="ebsb-select" id="ebsb-per-view">
                ${[1, 2, 3, 4].map(n => `<option value="${n}" ${draft.slides_per_view === n ? 'selected' : ''}>${n} Slide${n > 1 ? 's' : ''}</option>`).join('')}
              </select>
            </div>
            <div class="ebsb-field">
              <label class="ebsb-label"><span>Card Gap</span></label>
              <div class="ebsb-range-row">
                <input type="range" id="ebsb-gap" min="0" max="36" step="2" value="${draft.gap}" />
                <span class="ebsb-range-val" id="ebsb-gap-val">${draft.gap}px</span>
              </div>
            </div>
          ` : ''}
        `;

        leftPane.querySelectorAll('[data-ebsb-mode]').forEach(btn => {
          btn.addEventListener('click', () => { draft.display_mode = btn.dataset.ebsbMode; renderLeftPane(); renderPreview(selectedSlide); });
        });
        leftPane.querySelectorAll('[data-ebsb-style]').forEach(btn => {
          btn.addEventListener('click', () => { draft.slide_style = btn.dataset.ebsbStyle; renderLeftPane(); renderPreview(selectedSlide); });
        });
        const hEl = leftPane.querySelector('#ebsb-height');
        hEl.addEventListener('input', () => { draft.height = Number(hEl.value); leftPane.querySelector('#ebsb-height-val').textContent = `${draft.height}px`; renderPreview(selectedSlide); });
        const rEl = leftPane.querySelector('#ebsb-radius');
        rEl.addEventListener('input', () => { draft.border_radius = Number(rEl.value); leftPane.querySelector('#ebsb-radius-val').textContent = `${draft.border_radius}px`; renderPreview(selectedSlide); });
        const pvEl = leftPane.querySelector('#ebsb-per-view');
        if (pvEl) pvEl.addEventListener('change', () => { draft.slides_per_view = Number(pvEl.value); renderPreview(selectedSlide); });
        const gEl = leftPane.querySelector('#ebsb-gap');
        if (gEl) gEl.addEventListener('input', () => { draft.gap = Number(gEl.value); leftPane.querySelector('#ebsb-gap-val').textContent = `${draft.gap}px`; renderPreview(selectedSlide); });
        return;
      }

      if (leftTab === 'transitions') {
        leftPane.innerHTML = `
          <div class="ebsb-sec-title">Transition Effect</div>
          <div class="ebsb-card-grid">
            ${BS.TRANSITIONS.map(tr => `
              <button type="button" class="ebsb-option-card ${draft.transition === tr.id ? 'active' : ''}" data-ebsb-trans="${esc(tr.id)}">
                <div class="ebsb-opt-title">${esc(tr.label)}</div>
                <div class="ebsb-opt-desc">${esc(tr.desc)}</div>
              </button>
            `).join('')}
          </div>

          <div class="ebsb-sec-title">Timing &amp; Playback</div>
          <div class="ebsb-field">
            <label class="ebsb-label"><span>Transition Speed</span></label>
            <div class="ebsb-range-row">
              <input type="range" id="ebsb-speed" min="200" max="2000" step="50" value="${draft.transition_speed}" />
              <span class="ebsb-range-val" id="ebsb-speed-val">${draft.transition_speed}ms</span>
            </div>
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Easing Curve</label>
            <select class="ebsb-select" id="ebsb-easing">
              <option value="cubic-bezier(0.22, 1, 0.36, 1)" ${draft.easing === 'cubic-bezier(0.22, 1, 0.36, 1)' ? 'selected' : ''}>Smooth Out (Expo)</option>
              <option value="ease-in-out" ${draft.easing === 'ease-in-out' ? 'selected' : ''}>Ease In-Out</option>
              <option value="ease-out" ${draft.easing === 'ease-out' ? 'selected' : ''}>Ease Out</option>
              <option value="cubic-bezier(0.34, 1.56, 0.64, 1)" ${draft.easing === 'cubic-bezier(0.34, 1.56, 0.64, 1)' ? 'selected' : ''}>Spring Settle</option>
              <option value="linear" ${draft.easing === 'linear' ? 'selected' : ''}>Linear</option>
            </select>
          </div>
          <div class="ebsb-toggle-row"><span>Autoplay (Frontend)</span><input type="checkbox" id="ebsb-autoplay" ${draft.autoplay ? 'checked' : ''} /></div>
          <div class="ebsb-field" style="margin-top:8px;">
            <label class="ebsb-label"><span>Autoplay Interval</span></label>
            <div class="ebsb-range-row">
              <input type="range" id="ebsb-interval" min="1500" max="12000" step="500" value="${draft.autoplay_speed}" />
              <span class="ebsb-range-val" id="ebsb-interval-val">${(draft.autoplay_speed / 1000).toFixed(1)}s</span>
            </div>
          </div>
          <div class="ebsb-toggle-row"><span>Pause on Hover</span><input type="checkbox" id="ebsb-hover" ${draft.pause_on_hover ? 'checked' : ''} /></div>
          <div class="ebsb-toggle-row"><span>Infinite Loop</span><input type="checkbox" id="ebsb-loop" ${draft.loop ? 'checked' : ''} /></div>
          <div class="ebsb-toggle-row"><span>Touch / Pointer Swipe</span><input type="checkbox" id="ebsb-swipe" ${draft.swipe ? 'checked' : ''} /></div>
          <div class="ebsb-toggle-row"><span>Keyboard Navigation</span><input type="checkbox" id="ebsb-keyboard" ${draft.keyboard ? 'checked' : ''} /></div>
        `;

        leftPane.querySelectorAll('[data-ebsb-trans]').forEach(btn => {
          btn.addEventListener('click', () => {
            draft.transition = btn.dataset.ebsbTrans;
            renderLeftPane();
            renderPreview(selectedSlide);
            if (previewInstance) previewInstance.replayTransition();
          });
        });
        const spEl = leftPane.querySelector('#ebsb-speed');
        spEl.addEventListener('input', () => { draft.transition_speed = Number(spEl.value); leftPane.querySelector('#ebsb-speed-val').textContent = `${draft.transition_speed}ms`; renderPreview(selectedSlide); });
        leftPane.querySelector('#ebsb-easing').addEventListener('change', (e) => { draft.easing = e.target.value; renderPreview(selectedSlide); });
        leftPane.querySelector('#ebsb-autoplay').addEventListener('change', (e) => { draft.autoplay = e.target.checked; });
        const ivEl = leftPane.querySelector('#ebsb-interval');
        ivEl.addEventListener('input', () => { draft.autoplay_speed = Number(ivEl.value); leftPane.querySelector('#ebsb-interval-val').textContent = `${(draft.autoplay_speed / 1000).toFixed(1)}s`; });
        leftPane.querySelector('#ebsb-hover').addEventListener('change', (e) => { draft.pause_on_hover = e.target.checked; });
        leftPane.querySelector('#ebsb-loop').addEventListener('change', (e) => { draft.loop = e.target.checked; });
        leftPane.querySelector('#ebsb-swipe').addEventListener('change', (e) => { draft.swipe = e.target.checked; });
        leftPane.querySelector('#ebsb-keyboard').addEventListener('change', (e) => { draft.keyboard = e.target.checked; });
        return;
      }

      if (leftTab === 'controls') {
        leftPane.innerHTML = `
          <div class="ebsb-sec-title">Skin Theme</div>
          <div class="ebsb-card-grid">
            <button type="button" class="ebsb-option-card ${draft.skin === 'dark' ? 'active' : ''}" data-ebsb-skin="dark"><div class="ebsb-opt-title">Dark Overlay</div><div class="ebsb-opt-desc">Light icons for moody photos</div></button>
            <button type="button" class="ebsb-option-card ${draft.skin === 'light' ? 'active' : ''}" data-ebsb-skin="light"><div class="ebsb-opt-title">Light Crisp</div><div class="ebsb-opt-desc">Dark icons for bright photos</div></button>
          </div>

          <div class="ebsb-sec-title">Navigation Arrows</div>
          <div class="ebsb-toggle-row"><span>Show Arrows</span><input type="checkbox" id="ebsb-show-arrows" ${draft.show_arrows ? 'checked' : ''} /></div>
          <div class="ebsb-card-grid" style="margin-top:8px;">
            ${BS.ARROW_STYLES.map(a => `
              <button type="button" class="ebsb-option-card ${draft.arrow_style === a.id ? 'active' : ''}" data-ebsb-arrow="${esc(a.id)}">
                <div class="ebsb-opt-title">${esc(a.label)}</div>
              </button>
            `).join('')}
          </div>

          <div class="ebsb-sec-title">Pagination</div>
          <div class="ebsb-toggle-row"><span>Show Pagination</span><input type="checkbox" id="ebsb-show-dots" ${draft.show_dots ? 'checked' : ''} /></div>
          <div class="ebsb-card-grid" style="margin-top:8px;">
            ${BS.PAGINATION_STYLES.map(p => `
              <button type="button" class="ebsb-option-card ${draft.pagination_style === p.id ? 'active' : ''}" data-ebsb-pag="${esc(p.id)}">
                <div class="ebsb-opt-title">${esc(p.label)}</div>
              </button>
            `).join('')}
          </div>
          ${draft.pagination_style === 'thumbnails' ? `
            <div class="ebsb-field" style="margin-top:8px;">
              <label class="ebsb-label">Thumbnail Strip Position</label>
              <select class="ebsb-select" id="ebsb-thumb-pos">
                <option value="below" ${draft.thumb_position === 'below' ? 'selected' : ''}>Below Slider (Classic)</option>
                <option value="overlay" ${draft.thumb_position === 'overlay' ? 'selected' : ''}>Inside Bottom Overlay</option>
              </select>
            </div>
          ` : ''}

          <div class="ebsb-sec-title">Timer &amp; Counter</div>
          <div class="ebsb-card-grid">
            ${(BS.TIMER_STYLES || []).map(t => `
              <button type="button" class="ebsb-option-card ${draft.timer_style === t.id ? 'active' : ''}" data-ebsb-timer="${esc(t.id)}">
                <div class="ebsb-opt-title">${esc(t.label)}</div>
              </button>
            `).join('')}
          </div>
          <div class="ebsb-toggle-row" style="margin-top:8px;"><span>Slide Counter (01 / 04)</span><input type="checkbox" id="ebsb-show-counter" ${draft.show_counter ? 'checked' : ''} /></div>
        `;

        leftPane.querySelectorAll('[data-ebsb-skin]').forEach(btn => {
          btn.addEventListener('click', () => { draft.skin = btn.dataset.ebsbSkin; renderLeftPane(); renderPreview(selectedSlide); });
        });
        leftPane.querySelector('#ebsb-show-arrows').addEventListener('change', (e) => { draft.show_arrows = e.target.checked; renderPreview(selectedSlide); });
        leftPane.querySelectorAll('[data-ebsb-arrow]').forEach(btn => {
          btn.addEventListener('click', () => { draft.arrow_style = btn.dataset.ebsbArrow; renderLeftPane(); renderPreview(selectedSlide); });
        });
        leftPane.querySelector('#ebsb-show-dots').addEventListener('change', (e) => { draft.show_dots = e.target.checked; renderPreview(selectedSlide); });
        leftPane.querySelectorAll('[data-ebsb-pag]').forEach(btn => {
          btn.addEventListener('click', () => { draft.pagination_style = btn.dataset.ebsbPag; renderLeftPane(); renderPreview(selectedSlide); });
        });
        leftPane.querySelector('#ebsb-thumb-pos')?.addEventListener('change', (e) => { draft.thumb_position = e.target.value; renderPreview(selectedSlide); });
        leftPane.querySelectorAll('[data-ebsb-timer]').forEach(btn => {
          btn.addEventListener('click', () => { draft.timer_style = btn.dataset.ebsbTimer; draft.show_progress_bar = draft.timer_style === 'bar'; renderLeftPane(); renderPreview(selectedSlide); });
        });
        leftPane.querySelector('#ebsb-show-counter').addEventListener('change', (e) => { draft.show_counter = e.target.checked; renderPreview(selectedSlide); });
        return;
      }

      if (leftTab === 'code') {
        const snippet = BS.generateEmbedSnippet(draft);
        const jsonCfg = JSON.stringify(draft, null, 2);
        leftPane.innerHTML = `
          <div class="ebsb-sec-title">Separated Frontend Code</div>
          <p style="font-size:11px;color:#6d7882;line-height:1.45;margin:0 0 8px;">
            Copy this standalone snippet to show the slider on any frontend page using only <code>/banner-slider.css</code> and <code>/banner-slider.js</code>.
          </p>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <button type="button" class="ebsb-btn sm accent" id="ebsb-copy-html"><i class="fa fa-copy"></i> Copy HTML</button>
            <button type="button" class="ebsb-btn sm" id="ebsb-copy-json"><i class="fa fa-file-code-o"></i> Copy JSON</button>
          </div>
          <pre class="ebsb-code-box">${esc(snippet)}</pre>
        `;
        leftPane.querySelector('#ebsb-copy-html').addEventListener('click', (e) => copyText(snippet, e.currentTarget));
        leftPane.querySelector('#ebsb-copy-json').addEventListener('click', (e) => copyText(jsonCfg, e.currentTarget));
      }
    }

    function renderRightPane() {
      const sl = draft.slides[selectedSlide];
      if (!sl) return;
      rightTitle.textContent = `Slide #${selectedSlide + 1} Inspector`;
      rightPane.innerHTML = `
        <div class="ebsb-sec-title">Background Media</div>
        <div class="ebsb-field">
          <label class="ebsb-label">Type</label>
          <select class="ebsb-select" id="ebsb-s-bg-type">
            <option value="image" ${sl.bg_type === 'image' ? 'selected' : ''}>Photograph (Recommended)</option>
            <option value="color" ${sl.bg_type === 'color' ? 'selected' : ''}>Solid Color</option>
            <option value="gradient" ${sl.bg_type === 'gradient' ? 'selected' : ''}>Optional Gradient</option>
          </select>
        </div>
        ${sl.bg_type === 'image' ? `
          <div class="ebsb-field">
            <label class="ebsb-label">Image URL</label>
            <div style="display:flex;gap:6px;">
              <input class="ebsb-input" id="ebsb-s-bg-img" value="${esc(sl.bg_image)}" placeholder="/assets/images/... or https://..." style="flex:1;min-width:0;" />
              <button type="button" class="ebsb-btn" id="ebsb-s-bg-media" title="Open Media Library" style="white-space:nowrap;padding:5px 9px;"><i class="fa fa-picture-o"></i> Media</button>
            </div>
            ${photos.length ? `<div class="ebsb-photo-grid">
              ${photos.map(ph => `<button type="button" class="ebsb-photo-tile ${sl.bg_image === ph.url ? 'active' : ''}" data-ebsb-photo="${esc(ph.url)}" style="background-image:url('${esc(ph.url)}');"><span>${esc(ph.label)}</span></button>`).join('')}
            </div>` : ''}
          </div>
        ` : ''}
        ${sl.bg_type === 'gradient' ? `
          <div class="ebsb-field">
            <label class="ebsb-label">Subtle Gradient CSS</label>
            <input class="ebsb-input" id="ebsb-s-bg-grad" value="${esc(sl.bg_gradient)}" style="font-family:monospace;font-size:10px;" />
            <div class="ebsb-grad-swatches">
              ${SUBTLE_GRADIENT_SWATCHES.map(g => `<button type="button" class="ebsb-swatch" data-ebsb-grad="${esc(g)}" style="background:${esc(g)};" title="Apply muted gradient"></button>`).join('')}
            </div>
          </div>
        ` : ''}
        <div class="ebsb-row-2">
          <div class="ebsb-field">
            <label class="ebsb-label">Base Color</label>
            <input type="color" class="ebsb-input" id="ebsb-s-bg-color" value="${esc(/^#[0-9a-fA-F]{6}$/.test(sl.bg_color) ? sl.bg_color : '#1c1d21')}" style="height:32px;padding:2px;" />
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Scrim Overlay</label>
            <input class="ebsb-input" id="ebsb-s-overlay" value="${esc(sl.overlay_color)}" style="font-size:10px;" />
          </div>
        </div>
        <div class="ebsb-scrim-chips">
          ${SCRIM_PRESETS.map(sp => `<button type="button" class="ebsb-scrim-chip" data-ebsb-scrim="${esc(sp.value)}">${esc(sp.label)}</button>`).join('')}
        </div>

        <div class="ebsb-sec-title">Layer Content</div>
        <div class="ebsb-field">
          <label class="ebsb-label">Kicker Label</label>
          <input class="ebsb-input" id="ebsb-s-badge" value="${esc(sl.badge)}" placeholder="e.g. Architecture" />
        </div>
        <div class="ebsb-field">
          <label class="ebsb-label">Headline</label>
          <textarea class="ebsb-textarea" id="ebsb-s-title">${esc(sl.title)}</textarea>
        </div>
        <div class="ebsb-field">
          <label class="ebsb-label">Caption / Subtitle</label>
          <textarea class="ebsb-textarea" id="ebsb-s-subtitle">${esc(sl.subtitle)}</textarea>
        </div>
        <div class="ebsb-row-2">
          <div class="ebsb-field">
            <label class="ebsb-label">Primary CTA</label>
            <input class="ebsb-input" id="ebsb-s-cta-text" value="${esc(sl.cta_text)}" />
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Primary Link</label>
            <input class="ebsb-input" id="ebsb-s-cta-link" value="${esc(sl.cta_link)}" />
          </div>
        </div>
        <div class="ebsb-row-2">
          <div class="ebsb-field">
            <label class="ebsb-label">Secondary CTA</label>
            <input class="ebsb-input" id="ebsb-s-sec-text" value="${esc(sl.secondary_text)}" />
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Secondary Link</label>
            <input class="ebsb-input" id="ebsb-s-sec-link" value="${esc(sl.secondary_link)}" />
          </div>
        </div>

        <div class="ebsb-sec-title">Typography &amp; Alignment</div>
        <div class="ebsb-row-2">
          <div class="ebsb-field">
            <label class="ebsb-label">Text Color</label>
            <input type="color" class="ebsb-input" id="ebsb-s-text-color" value="${esc(/^#[0-9a-fA-F]{6}$/.test(sl.text_color) ? sl.text_color : '#ffffff')}" style="height:32px;padding:2px;" />
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Accent Color</label>
            <input type="color" class="ebsb-input" id="ebsb-s-accent" value="${esc(/^#[0-9a-fA-F]{6}$/.test(sl.accent_color) ? sl.accent_color : '#B7084E')}" style="height:32px;padding:2px;" />
          </div>
        </div>
        <div class="ebsb-row-2">
          <div class="ebsb-field">
            <label class="ebsb-label">Horizontal</label>
            <select class="ebsb-select" id="ebsb-s-align">
              <option value="left" ${sl.align === 'left' ? 'selected' : ''}>Left</option>
              <option value="center" ${sl.align === 'center' ? 'selected' : ''}>Center</option>
              <option value="right" ${sl.align === 'right' ? 'selected' : ''}>Right</option>
            </select>
          </div>
          <div class="ebsb-field">
            <label class="ebsb-label">Vertical</label>
            <select class="ebsb-select" id="ebsb-s-valign">
              <option value="top" ${sl.vertical_align === 'top' ? 'selected' : ''}>Top</option>
              <option value="center" ${sl.vertical_align === 'center' ? 'selected' : ''}>Middle</option>
              <option value="bottom" ${sl.vertical_align === 'bottom' ? 'selected' : ''}>Bottom</option>
            </select>
          </div>
        </div>
        <div class="ebsb-field">
          <label class="ebsb-label">Layer Entrance</label>
          <select class="ebsb-select" id="ebsb-s-anim">
            <option value="fadeUp" ${sl.content_animation === 'fadeUp' ? 'selected' : ''}>Fade Up</option>
            <option value="fadeLeft" ${sl.content_animation === 'fadeLeft' ? 'selected' : ''}>Fade Left</option>
            <option value="zoomIn" ${sl.content_animation === 'zoomIn' ? 'selected' : ''}>Zoom In</option>
            <option value="slideUp" ${sl.content_animation === 'slideUp' ? 'selected' : ''}>Slide Up</option>
            <option value="none" ${sl.content_animation === 'none' ? 'selected' : ''}>None</option>
          </select>
        </div>
      `;

      const bindSlide = (sel, key, rerenderLeft) => {
        const el = rightPane.querySelector(sel);
        if (!el) return;
        const ev = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(ev, () => {
          sl[key] = el.value;
          if (rerenderLeft && leftTab === 'slides') renderLeftPane();
          if (leftTab === 'code') renderLeftPane();
          renderPreview(selectedSlide);
        });
      };

      bindSlide('#ebsb-s-badge', 'badge');
      bindSlide('#ebsb-s-title', 'title', true);
      bindSlide('#ebsb-s-subtitle', 'subtitle');
      bindSlide('#ebsb-s-cta-text', 'cta_text');
      bindSlide('#ebsb-s-cta-link', 'cta_link');
      bindSlide('#ebsb-s-sec-text', 'secondary_text');
      bindSlide('#ebsb-s-sec-link', 'secondary_link');
      bindSlide('#ebsb-s-bg-grad', 'bg_gradient', true);
      bindSlide('#ebsb-s-bg-img', 'bg_image', true);
      rightPane.querySelector('#ebsb-s-bg-media')?.addEventListener('click', () => {
        if (!window.EmbroideryMedia?.open) return;
        window.EmbroideryMedia.open({
          value: sl.bg_image || '',
          title: 'Choose Slide Image',
          onSelect: (item) => {
            sl.bg_image = item.url;
            renderRightPane();
            if (leftTab === 'slides') renderLeftPane();
            renderPreview(selectedSlide);
          }
        });
      });
      bindSlide('#ebsb-s-bg-color', 'bg_color', true);
      bindSlide('#ebsb-s-overlay', 'overlay_color');
      bindSlide('#ebsb-s-text-color', 'text_color');
      bindSlide('#ebsb-s-accent', 'accent_color');
      bindSlide('#ebsb-s-align', 'align');
      bindSlide('#ebsb-s-valign', 'vertical_align');
      bindSlide('#ebsb-s-anim', 'content_animation');

      rightPane.querySelector('#ebsb-s-bg-type').addEventListener('change', (e) => {
        sl.bg_type = e.target.value;
        if (sl.bg_type === 'image' && !sl.bg_image && photos.length) {
          sl.bg_image = photos[selectedSlide % photos.length].url;
        }
        if (sl.bg_type === 'gradient' && !sl.bg_gradient) {
          sl.bg_gradient = SUBTLE_GRADIENT_SWATCHES[0];
        }
        renderRightPane();
        if (leftTab === 'slides') renderLeftPane();
        renderPreview(selectedSlide);
      });

      rightPane.querySelectorAll('[data-ebsb-photo]').forEach(tile => {
        tile.addEventListener('click', () => {
          sl.bg_image = tile.dataset.ebsbPhoto;
          renderRightPane();
          if (leftTab === 'slides') renderLeftPane();
          renderPreview(selectedSlide);
        });
      });

      rightPane.querySelectorAll('[data-ebsb-scrim]').forEach(chip => {
        chip.addEventListener('click', () => {
          sl.overlay_color = chip.dataset.ebsbScrim;
          const inp = rightPane.querySelector('#ebsb-s-overlay');
          if (inp) inp.value = sl.overlay_color;
          renderPreview(selectedSlide);
        });
      });

      rightPane.querySelectorAll('[data-ebsb-grad]').forEach(sw => {
        sw.addEventListener('click', () => {
          sl.bg_gradient = sw.dataset.ebsbGrad;
          renderRightPane();
          if (leftTab === 'slides') renderLeftPane();
          renderPreview(selectedSlide);
        });
      });
    }

    backdrop.querySelectorAll('[data-ebsb-tab]').forEach(tab => {
      tab.addEventListener('click', () => {
        leftTab = tab.dataset.ebsbTab;
        backdrop.querySelectorAll('[data-ebsb-tab]').forEach(t => t.classList.toggle('active', t === tab));
        renderLeftPane();
      });
    });

    backdrop.querySelectorAll('[data-ebsb-device]').forEach(btn => {
      btn.addEventListener('click', () => {
        device = btn.dataset.ebsbDevice;
        backdrop.querySelectorAll('[data-ebsb-device]').forEach(b => b.classList.toggle('active', b === btn));
        renderPreview(selectedSlide);
      });
    });

    playBtn.addEventListener('click', () => {
      previewAutoplay = !previewAutoplay;
      playBtn.innerHTML = previewAutoplay ? '<i class="fa fa-pause"></i> Autoplay On' : '<i class="fa fa-play"></i> Autoplay';
      playBtn.classList.toggle('accent', previewAutoplay);
      if (previewInstance) previewInstance.setAutoplay(previewAutoplay);
    });

    backdrop.querySelector('#ebsb-reset-btn').addEventListener('click', () => {
      draft = clone(initial); selectedSlide = 0; renderLeftPane(); renderRightPane(); renderPreview(0);
    });
    backdrop.querySelector('#ebsb-cancel-btn').addEventListener('click', () => {
      if (typeof opts.onCancel === 'function') opts.onCancel();
      close();
    });
    backdrop.querySelector('#ebsb-save-btn').addEventListener('click', () => {
      if (typeof opts.onSave === 'function') opts.onSave(BS.normalizeSettings(draft));
      close();
    });
    backdrop.querySelector('#ebsb-stage-prev').addEventListener('click', () => { if (previewInstance) previewInstance.prev(); });
    backdrop.querySelector('#ebsb-stage-next').addEventListener('click', () => { if (previewInstance) previewInstance.next(); });
    backdrop.querySelector('#ebsb-replay-btn').addEventListener('click', () => { if (previewInstance) previewInstance.replayTransition(); });
    backdrop.querySelector('#ebsb-dup-active-slide').addEventListener('click', () => duplicateSlide(selectedSlide));
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) { if (typeof opts.onCancel === 'function') opts.onCancel(); close(); }
    });

    renderLeftPane();
    renderRightPane();
    renderPreview(0);
  }

  root.EmbroideryBannerSliderBuilder = { open };
})(typeof window !== 'undefined' ? window : this);
