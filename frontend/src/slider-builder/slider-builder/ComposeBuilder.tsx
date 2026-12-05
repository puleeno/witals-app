import {createMemo, createSignal, For, Show} from 'solid-js';
import {
  generateSemanticHtml,
  generateStandaloneCss,
  runSeoAndCwvAudit,
} from './exportGenerator';
import {
  BANNER_TEMPLATES,
  createSlideTemplate,
  IMAGE_PRESETS,
  LAYER_ANIMATION_OPTIONS,
  LAYOUT_MODE_OPTIONS,
  SLIDE_KIND_OPTIONS,
  TRANSITION_OPTIONS,
} from './presets';
import {
  AspectRatioOption,
  CarouselLayout,
  FocalPoint,
  LayerAnimation,
  SlideItem,
  SlideKind,
  SliderConfig,
  TextAlignment,
  TransitionEffect,
} from '../slider-core/types';
import './ComposeBuilder.css';

export interface ComposeBuilderProps {
  banners: SliderConfig[];
  activeBannerId: string;
  config: SliderConfig;
  activeIndex: number;
  onSelectBanner: (id: string) => void;
  onCreateBanner: (newBanner: SliderConfig) => void;
  onDeleteBanner: (id: string) => void;
  onSelectSlide: (index: number) => void;
  onUpdateConfig: (updater: (prev: SliderConfig) => SliderConfig) => void;
}

type BuilderTab = 'slides' | 'engine' | 'audit';
type ExportTab = 'html' | 'css' | 'json';

export default function ComposeBuilder(props: ComposeBuilderProps) {
  const [activeTab, setActiveTab] = createSignal<BuilderTab>('slides');
  const [exportTab, setExportTab] = createSignal<ExportTab>('html');
  const [copiedLabel, setCopiedLabel] = createSignal('');
  const [showTemplatePicker, setShowTemplatePicker] = createSignal(false);

  const safeIndex = createMemo(() => {
    const total = props.config.slides.length;
    if (total === 0) return 0;
    return Math.max(0, Math.min(props.activeIndex, total - 1));
  });

  const activeSlide = createMemo<SlideItem | undefined>(
    () => props.config.slides[safeIndex()],
  );

  const auditChecks = createMemo(() => runSeoAndCwvAudit(props.config));

  const passedChecksCount = createMemo(
    () => auditChecks().filter((c) => c.passed).length,
  );

  const exportCode = createMemo(() => {
    const mode = exportTab();
    if (mode === 'html') return generateSemanticHtml(props.config);
    if (mode === 'css') return generateStandaloneCss(props.config);
    return JSON.stringify(props.config, null, 2);
  });

  function updateSlideField<K extends keyof SlideItem>(
    field: K,
    value: SlideItem[K],
  ) {
    const targetIdx = safeIndex();
    props.onUpdateConfig((prev) => ({
      ...prev,
      slides: prev.slides.map((slide, idx) =>
        idx === targetIdx ? {...slide, [field]: value} : slide,
      ),
    }));
  }

  function addSlideOfKind(kind: SlideKind) {
    const nextNumber = props.config.slides.length + 1;
    const newSlide = createSlideTemplate(kind, nextNumber);
    const nextIdx = props.config.slides.length;
    props.onUpdateConfig((prev) => ({
      ...prev,
      slides: [...prev.slides, newSlide],
    }));
    props.onSelectSlide(nextIdx);
  }

  function duplicateActiveSlide() {
    const current = activeSlide();
    if (!current) return;
    const targetIdx = safeIndex();
    const copy: SlideItem = {
      ...current,
      id: `slide-${Date.now()}`,
      headline: `${current.headline} (Copy)`,
    };
    props.onUpdateConfig((prev) => {
      const next = [...prev.slides];
      next.splice(targetIdx + 1, 0, copy);
      return {...prev, slides: next};
    });
    props.onSelectSlide(targetIdx + 1);
  }

  function moveSlide(index: number, direction: -1 | 1) {
    const target = index + direction;
    if (target < 0 || target >= props.config.slides.length) return;
    props.onUpdateConfig((prev) => {
      const next = [...prev.slides];
      const [moved] = next.splice(index, 1);
      next.splice(target, 0, moved);
      return {...prev, slides: next};
    });
    props.onSelectSlide(target);
  }

  function deleteSlide(index: number) {
    if (props.config.slides.length <= 1) return;
    props.onUpdateConfig((prev) => ({
      ...prev,
      slides: prev.slides.filter((_, idx) => idx !== index),
    }));
    if (safeIndex() >= props.config.slides.length - 1) {
      props.onSelectSlide(Math.max(0, props.config.slides.length - 2));
    }
  }

  async function copyExportCode() {
    try {
      await navigator.clipboard.writeText(exportCode());
      setCopiedLabel('Copied');
      window.setTimeout(() => setCopiedLabel(''), 1800);
    } catch {
      setCopiedLabel('Select & copy');
      window.setTimeout(() => setCopiedLabel(''), 1800);
    }
  }

  return (
    <div class="cb-panel">
      {/* Multi-Slider / Banner Collection Manager */}
      <div class="cb-banner-bar">
        <div class="cb-banner-row">
          <span class="cb-section-label">
            Banner Collection ({props.banners.length})
          </span>
          <div class="cb-preset-row">
            <button
              type="button"
              class="cb-preset-btn is-active"
              onClick={() => setShowTemplatePicker((v) => !v)}
            >
              {showTemplatePicker() ? 'Close Templates' : '+ New Banner'}
            </button>
            <button
              type="button"
              class="cb-preset-btn"
              disabled={props.banners.length <= 1}
              onClick={() => props.onDeleteBanner(props.activeBannerId)}
            >
              Delete
            </button>
          </div>
        </div>

        <div class="cb-banner-row">
          <select
            aria-label="Active banner"
            class="cb-banner-select"
            value={props.activeBannerId}
            onChange={(e) => props.onSelectBanner(e.currentTarget.value)}
          >
            <For each={props.banners}>
              {(banner) => (
                <option value={banner.id}>
                  {banner.title} ({banner.layout} · {banner.slides.length} slides)
                </option>
              )}
            </For>
          </select>
          <input
            type="text"
            aria-label="Rename active banner"
            class="cb-input"
            style={{flex: '1', 'min-width': '160px'}}
            value={props.config.title}
            onInput={(e) =>
              props.onUpdateConfig((prev) => ({
                ...prev,
                title: e.currentTarget.value,
              }))
            }
          />
        </div>

        <Show when={showTemplatePicker()}>
          <div class="cb-fx-grid">
            <For each={BANNER_TEMPLATES}>
              {(tpl) => (
                <button
                  type="button"
                  class="cb-fx-card"
                  onClick={() => {
                    props.onCreateBanner(tpl.build());
                    setShowTemplatePicker(false);
                  }}
                >
                  <span class="cb-fx-name">{tpl.label}</span>
                  <span class="cb-fx-desc">{tpl.summary}</span>
                </button>
              )}
            </For>
          </div>
        </Show>
      </div>

      <div class="cb-header">
        <div class="cb-title-group">
          <h2 class="cb-title">Compose Mode</h2>
          <p class="cb-subtitle">
            5 banner types · 6 layout modes · 7 transitions
          </p>
        </div>

        <div class="cb-tabs" role="tablist" aria-label="Builder panels">
          <button
            type="button"
            role="tab"
            class="cb-tab"
            classList={{'is-active': activeTab() === 'slides'}}
            aria-selected={activeTab() === 'slides'}
            onClick={() => setActiveTab('slides')}
          >
            Slides &amp; Types
          </button>
          <button
            type="button"
            role="tab"
            class="cb-tab"
            classList={{'is-active': activeTab() === 'engine'}}
            aria-selected={activeTab() === 'engine'}
            onClick={() => setActiveTab('engine')}
          >
            Layouts &amp; FX
          </button>
          <button
            type="button"
            role="tab"
            class="cb-tab"
            classList={{'is-active': activeTab() === 'audit'}}
            aria-selected={activeTab() === 'audit'}
            onClick={() => setActiveTab('audit')}
          >
            SEO &amp; Export
          </button>
        </div>
      </div>

      {/* TAB 1: SLIDES & BANNER TYPES */}
      <Show when={activeTab() === 'slides'}>
        <div class="cb-deck-bar">
          <div class="cb-deck-top">
            <h3 class="cb-section-label">
              Slide Deck ({props.config.slides.length})
            </h3>
            <div class="cb-preset-row">
              <button
                type="button"
                class="cb-preset-btn"
                onClick={duplicateActiveSlide}
              >
                Duplicate
              </button>
              <button
                type="button"
                class="cb-preset-btn is-active"
                onClick={() => addSlideOfKind('hero')}
              >
                + Hero
              </button>
              <button
                type="button"
                class="cb-preset-btn"
                onClick={() => addSlideOfKind('image-only')}
              >
                + Image
              </button>
              <button
                type="button"
                class="cb-preset-btn"
                onClick={() => addSlideOfKind('split')}
              >
                + Product
              </button>
              <button
                type="button"
                class="cb-preset-btn"
                onClick={() => addSlideOfKind('promo')}
              >
                + Promo
              </button>
            </div>
          </div>

          <div class="cb-deck-list">
            <For each={props.config.slides}>
              {(slide, idx) => (
                <div
                  class="cb-deck-row"
                  classList={{'is-active': idx() === safeIndex()}}
                >
                  <button
                    type="button"
                    class="cb-deck-select"
                    onClick={() => props.onSelectSlide(idx())}
                  >
                    <span class="cb-deck-index">
                      {String(idx() + 1).padStart(2, '0')}
                    </span>
                    <img
                      class="cb-deck-thumb"
                      src={slide.imageUrl}
                      alt=""
                      width={88}
                      height={56}
                      referrerPolicy="no-referrer"
                    />
                    <span class="cb-deck-copy">
                      <span class="cb-deck-name">
                        {slide.headline ||
                          (slide.kind === 'image-only'
                            ? slide.alt || `Image Slide ${idx() + 1}`
                            : `Untitled Slide ${idx() + 1}`)}
                      </span>
                      <span class="cb-deck-kind">{slide.kind} banner</span>
                    </span>
                  </button>

                  <div class="cb-deck-actions">
                    <button
                      type="button"
                      class="cb-icon-btn"
                      aria-label={`Move slide ${idx() + 1} up`}
                      disabled={idx() === 0}
                      onClick={() => moveSlide(idx(), -1)}
                    >
                      ↑
                    </button>
                    <button
                      type="button"
                      class="cb-icon-btn"
                      aria-label={`Move slide ${idx() + 1} down`}
                      disabled={idx() === props.config.slides.length - 1}
                      onClick={() => moveSlide(idx(), 1)}
                    >
                      ↓
                    </button>
                    <button
                      type="button"
                      class="cb-icon-btn"
                      aria-label={`Delete slide ${idx() + 1}`}
                      disabled={props.config.slides.length <= 1}
                      onClick={() => deleteSlide(idx())}
                    >
                      ×
                    </button>
                  </div>
                </div>
              )}
            </For>
          </div>
        </div>

        <Show when={activeSlide()}>
          {(slide) => (
            <div class="cb-form-grid">
              <div class="cb-field cb-field-full">
                <span class="cb-label">Slide / Banner Type</span>
                <div class="cb-preset-row">
                  <For each={SLIDE_KIND_OPTIONS}>
                    {(kindOpt) => (
                      <button
                        type="button"
                        class="cb-preset-btn"
                        classList={{'is-active': slide().kind === kindOpt.value}}
                        onClick={() => updateSlideField('kind', kindOpt.value)}
                      >
                        {kindOpt.label}
                      </button>
                    )}
                  </For>
                </div>
              </div>

              <div class="cb-field cb-field-full">
                <span class="cb-label">Media Preset</span>
                <div class="cb-preset-row">
                  <For each={IMAGE_PRESETS}>
                    {(preset) => (
                      <button
                        type="button"
                        class="cb-preset-btn"
                        classList={{'is-active': slide().imageUrl === preset.url}}
                        onClick={() => {
                          updateSlideField('imageUrl', preset.url);
                          updateSlideField('alt', preset.defaultAlt);
                        }}
                      >
                        {preset.label}
                      </button>
                    )}
                  </For>
                </div>
              </div>

              <div class="cb-field cb-field-full">
                <label class="cb-label" for="cb-image-url">
                  Image / Poster URL
                </label>
                <input
                  id="cb-image-url"
                  type="text"
                  class="cb-input"
                  value={slide().imageUrl}
                  onInput={(e) =>
                    updateSlideField('imageUrl', e.currentTarget.value)
                  }
                />
              </div>

              <Show when={slide().kind === 'video'}>
                <div class="cb-field cb-field-full">
                  <label class="cb-label" for="cb-video-url">
                    Video MP4 / WebM URL (optional, poster paints LCP first)
                  </label>
                  <input
                    id="cb-video-url"
                    type="text"
                    class="cb-input"
                    value={slide().mediaUrl ?? ''}
                    placeholder="https://example.com/reel.mp4"
                    onInput={(e) =>
                      updateSlideField('mediaUrl', e.currentTarget.value)
                    }
                  />
                </div>
              </Show>

              <div class="cb-field cb-field-full">
                <label class="cb-label" for="cb-image-alt">
                  SEO Image Alt Text
                </label>
                <input
                  id="cb-image-alt"
                  type="text"
                  class="cb-input"
                  value={slide().alt}
                  placeholder="Describe image for search engines & screen readers"
                  onInput={(e) =>
                    updateSlideField('alt', e.currentTarget.value)
                  }
                />
              </div>

              <Show when={slide().kind !== 'image-only'}>
                <div class="cb-field">
                  <label class="cb-label" for="cb-kicker">
                    Kicker
                  </label>
                  <input
                    id="cb-kicker"
                    type="text"
                    class="cb-input"
                    value={slide().kicker}
                    onInput={(e) =>
                      updateSlideField('kicker', e.currentTarget.value)
                    }
                  />
                </div>

                <div class="cb-field">
                  <label class="cb-label" for="cb-layer-anim">
                    Layer Entrance
                  </label>
                  <select
                    id="cb-layer-anim"
                    class="cb-select"
                    value={slide().layerAnimation}
                    onChange={(e) =>
                      updateSlideField(
                        'layerAnimation',
                        e.currentTarget.value as LayerAnimation,
                      )
                    }
                  >
                    <For each={LAYER_ANIMATION_OPTIONS}>
                      {(opt) => <option value={opt.value}>{opt.label}</option>}
                    </For>
                  </select>
                </div>

                <div class="cb-field cb-field-full">
                  <label class="cb-label" for="cb-headline">
                    {slide().kind === 'testimonial'
                      ? 'Quote Text'
                      : `Headline (${safeIndex() === 0 ? '<h1> Hero SEO' : '<h2> Slide'})`}
                  </label>
                  <input
                    id="cb-headline"
                    type="text"
                    class="cb-input"
                    value={slide().headline}
                    onInput={(e) =>
                      updateSlideField('headline', e.currentTarget.value)
                    }
                  />
                </div>

                <Show when={slide().kind === 'testimonial'}>
                  <div class="cb-field">
                    <label class="cb-label" for="cb-author">
                      Author Name
                    </label>
                    <input
                      id="cb-author"
                      type="text"
                      class="cb-input"
                      value={slide().authorName ?? ''}
                      onInput={(e) =>
                        updateSlideField('authorName', e.currentTarget.value)
                      }
                    />
                  </div>
                </Show>

                <Show
                  when={
                    slide().kind === 'split' ||
                    slide().kind === 'promo' ||
                    slide().kind === 'testimonial'
                  }
                >
                  <div
                    class="cb-field"
                    classList={{'cb-field-full': slide().kind !== 'testimonial'}}
                  >
                    <label class="cb-label" for="cb-meta-line">
                      {slide().kind === 'testimonial'
                        ? 'Role & Organization'
                        : 'Price / Offer / Spec Line'}
                    </label>
                    <input
                      id="cb-meta-line"
                      type="text"
                      class="cb-input"
                      value={slide().secondaryMeta ?? ''}
                      placeholder="$1,490 · Free Shipping · In Stock"
                      onInput={(e) =>
                        updateSlideField('secondaryMeta', e.currentTarget.value)
                      }
                    />
                  </div>
                </Show>

                <Show when={slide().kind !== 'testimonial'}>
                  <div class="cb-field cb-field-full">
                    <label class="cb-label" for="cb-desc">
                      Description
                    </label>
                    <textarea
                      id="cb-desc"
                      class="cb-textarea"
                      value={slide().description}
                      onInput={(e) =>
                        updateSlideField('description', e.currentTarget.value)
                      }
                    />
                  </div>
                </Show>

                <div class="cb-field">
                  <label class="cb-label" for="cb-cta-label">
                    Primary CTA Label
                  </label>
                  <input
                    id="cb-cta-label"
                    type="text"
                    class="cb-input"
                    value={slide().ctaLabel}
                    onInput={(e) =>
                      updateSlideField('ctaLabel', e.currentTarget.value)
                    }
                  />
                </div>

                <div class="cb-field">
                  <label class="cb-label" for="cb-cta-href">
                    CTA Link
                  </label>
                  <input
                    id="cb-cta-href"
                    type="text"
                    class="cb-input"
                    value={slide().ctaHref}
                    onInput={(e) =>
                      updateSlideField('ctaHref', e.currentTarget.value)
                    }
                  />
                </div>

                <Show when={slide().kind === 'split' || slide().kind === 'promo'}>
                  <div class="cb-field cb-field-full">
                    <label class="cb-label" for="cb-cta-secondary">
                      Secondary CTA Label (optional)
                    </label>
                    <input
                      id="cb-cta-secondary"
                      type="text"
                      class="cb-input"
                      value={slide().secondaryCtaLabel ?? ''}
                      placeholder="Spec Sheet"
                      onInput={(e) =>
                        updateSlideField(
                          'secondaryCtaLabel',
                          e.currentTarget.value,
                        )
                      }
                    />
                  </div>
                </Show>

                <div class="cb-field">
                  <label class="cb-label" for="cb-align">
                    {slide().kind === 'split'
                      ? 'Copy Column Side'
                      : 'Layer Alignment'}
                  </label>
                  <select
                    id="cb-align"
                    class="cb-select"
                    value={slide().align}
                    onChange={(e) =>
                      updateSlideField(
                        'align',
                        e.currentTarget.value as TextAlignment,
                      )
                    }
                  >
                    <option value="left">Left</option>
                    <Show when={slide().kind !== 'split'}>
                      <option value="center">Center</option>
                    </Show>
                    <option value="right">Right</option>
                  </select>
                </div>
              </Show>

              <div class="cb-field">
                <label class="cb-label" for="cb-focal">
                  Focal Point
                </label>
                <select
                  id="cb-focal"
                  class="cb-select"
                  value={slide().focalPoint}
                  onChange={(e) =>
                    updateSlideField(
                      'focalPoint',
                      e.currentTarget.value as FocalPoint,
                    )
                  }
                >
                  <option value="center">Center</option>
                  <option value="top">Top</option>
                  <option value="bottom">Bottom</option>
                  <option value="left">Left</option>
                  <option value="right">Right</option>
                </select>
              </div>

              <Show
                when={
                  slide().kind !== 'split' && slide().kind !== 'image-only'
                }
              >
                <div class="cb-field cb-field-full">
                  <div class="cb-label-row">
                    <label class="cb-label" for="cb-scrim">
                      Contrast Scrim Overlay
                    </label>
                    <span class="cb-value-readout">
                      {slide().scrimStrength}%
                    </span>
                  </div>
                  <input
                    id="cb-scrim"
                    type="range"
                    class="cb-range"
                    min={0}
                    max={90}
                    step={2}
                    value={slide().scrimStrength}
                    onInput={(e) =>
                      updateSlideField(
                        'scrimStrength',
                        Number(e.currentTarget.value),
                      )
                    }
                  />
                </div>
              </Show>
            </div>
          )}
        </Show>
      </Show>

      {/* TAB 2: LAYOUT MODES & EFFECTS */}
      <Show when={activeTab() === 'engine'}>
        <div class="cb-form-grid">
          <div class="cb-field cb-field-full">
            <span class="cb-label">Layout Mode (10 Layouts)</span>
            <div class="cb-fx-grid">
              <For each={LAYOUT_MODE_OPTIONS}>
                {(mode) => (
                  <button
                    type="button"
                    class="cb-fx-card"
                    classList={{'is-active': props.config.layout === mode.value}}
                    onClick={() =>
                      props.onUpdateConfig((prev) => ({
                        ...prev,
                        layout: mode.value as CarouselLayout,
                      }))
                    }
                  >
                    <span class="cb-fx-name">{mode.label}</span>
                    <span class="cb-fx-desc">{mode.summary}</span>
                  </button>
                )}
              </For>
            </div>
          </div>

          <div class="cb-field cb-field-full">
            <label class="cb-label" for="cb-aspect-ratio">
              Locked Aspect Ratio (CLS = 0)
            </label>
            <select
              id="cb-aspect-ratio"
              class="cb-select"
              value={props.config.aspectRatio}
              onChange={(e) =>
                props.onUpdateConfig((prev) => ({
                  ...prev,
                  aspectRatio: e.currentTarget.value as AspectRatioOption,
                }))
              }
            >
              <option value="16/9">16 : 9 Widescreen</option>
              <option value="21/9">21 : 9 Cinema Banner</option>
              <option value="16/10">16 : 10 Editorial</option>
              <option value="4/3">4 : 3 Classic</option>
            </select>
          </div>

          <div class="cb-field cb-field-full">
            <span class="cb-label">Master Transition Preset</span>
            <div class="cb-fx-grid">
              <For each={TRANSITION_OPTIONS}>
                {(fx) => (
                  <button
                    type="button"
                    class="cb-fx-card"
                    classList={{'is-active': props.config.transition === fx.value}}
                    onClick={() =>
                      props.onUpdateConfig((prev) => ({
                        ...prev,
                        transition: fx.value as TransitionEffect,
                      }))
                    }
                  >
                    <span class="cb-fx-name">{fx.label}</span>
                    <span class="cb-fx-desc">{fx.summary}</span>
                  </button>
                )}
              </For>
            </div>
          </div>

          <div class="cb-field">
            <div class="cb-label-row">
              <label class="cb-label" for="cb-duration">
                Transition Duration
              </label>
              <span class="cb-value-readout">{props.config.durationMs} ms</span>
            </div>
            <input
              id="cb-duration"
              type="range"
              class="cb-range"
              min={250}
              max={1200}
              step={50}
              value={props.config.durationMs}
              onInput={(e) =>
                props.onUpdateConfig((prev) => ({
                  ...prev,
                  durationMs: Number(e.currentTarget.value),
                }))
              }
            />
          </div>

          <div class="cb-field">
            <div class="cb-label-row">
              <label class="cb-label" for="cb-interval">
                Autoplay Interval
              </label>
              <span class="cb-value-readout">
                {(props.config.intervalMs / 1000).toFixed(1)} s
              </span>
            </div>
            <input
              id="cb-interval"
              type="range"
              class="cb-range"
              min={2000}
              max={9000}
              step={500}
              value={props.config.intervalMs}
              onInput={(e) =>
                props.onUpdateConfig((prev) => ({
                  ...prev,
                  intervalMs: Number(e.currentTarget.value),
                }))
              }
            />
          </div>

          <div class="cb-field cb-field-full">
            <span class="cb-label">Playback &amp; Controls</span>
            <div class="cb-toggle-grid">
              <label class="cb-toggle-item">
                <span>Autoplay</span>
                <input
                  type="checkbox"
                  checked={props.config.autoplay}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      autoplay: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Infinite Loop</span>
                <input
                  type="checkbox"
                  checked={props.config.loop}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      loop: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Pause on Hover</span>
                <input
                  type="checkbox"
                  checked={props.config.pauseOnHover}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      pauseOnHover: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Navigation Arrows</span>
                <input
                  type="checkbox"
                  checked={props.config.showArrows}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      showArrows: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Pagination Dots</span>
                <input
                  type="checkbox"
                  checked={props.config.showDots}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      showDots: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Thumbnail Strip</span>
                <input
                  type="checkbox"
                  checked={props.config.showThumbnails}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      showThumbnails: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
              <label class="cb-toggle-item">
                <span>Progress Bar</span>
                <input
                  type="checkbox"
                  checked={props.config.showProgress}
                  onChange={(e) =>
                    props.onUpdateConfig((prev) => ({
                      ...prev,
                      showProgress: e.currentTarget.checked,
                    }))
                  }
                />
              </label>
            </div>
          </div>
        </div>
      </Show>

      {/* TAB 3: SEO & CWV AUDIT + EXPORT */}
      <Show when={activeTab() === 'audit'}>
        <div class="cb-deck-top">
          <h3 class="cb-section-label">
            Live Core Web Vitals &amp; SEO Checks ({passedChecksCount()}/
            {auditChecks().length} passing)
          </h3>
        </div>

        <div class="cb-audit-list">
          <For each={auditChecks()}>
            {(check) => (
              <div class="cb-audit-row">
                <div class="cb-audit-top">
                  <span class="cb-audit-title">
                    {check.metricTag} · {check.label}
                  </span>
                  <span
                    class="cb-audit-status"
                    classList={{
                      'is-pass': check.passed,
                      'is-warn': !check.passed,
                    }}
                  >
                    {check.passed ? 'Passed' : 'Review'}
                  </span>
                </div>
                <p class="cb-audit-detail">{check.detail}</p>
              </div>
            )}
          </For>
        </div>

        <div class="cb-code-toolbar">
          <div class="cb-tabs" role="tablist" aria-label="Export format">
            <button
              type="button"
              role="tab"
              class="cb-tab"
              classList={{'is-active': exportTab() === 'html'}}
              onClick={() => setExportTab('html')}
            >
              Semantic HTML
            </button>
            <button
              type="button"
              role="tab"
              class="cb-tab"
              classList={{'is-active': exportTab() === 'css'}}
              onClick={() => setExportTab('css')}
            >
              Pure CSS
            </button>
            <button
              type="button"
              role="tab"
              class="cb-tab"
              classList={{'is-active': exportTab() === 'json'}}
              onClick={() => setExportTab('json')}
            >
              JSON Schema
            </button>
          </div>

          <button
            type="button"
            class="cb-preset-btn is-active"
            onClick={copyExportCode}
          >
            {copiedLabel() || 'Copy Snippet'}
          </button>
        </div>

        <pre class="cb-code-pre">
          <code>{exportCode()}</code>
        </pre>
      </Show>
    </div>
  );
}
