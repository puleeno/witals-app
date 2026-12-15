import {
  createEffect,
  createMemo,
  createSignal,
  For,
  onCleanup,
  Show,
  untrack,
} from 'solid-js';
import {SlideItem, SliderConfig} from '../slider-core/types';
import './FrontendPreview.css';

interface DisintegrateShard {
  col: number;
  row: number;
  dx: string;
  dy: string;
  rot: string;
  delay: string;
}

const DISINTEGRATE_SHARDS: DisintegrateShard[] = (() => {
  const shards: DisintegrateShard[] = [];
  for (let row = 0; row < 3; row += 1) {
    for (let col = 0; col < 5; col += 1) {
      const nx = col - 2;
      const ny = row - 1;
      const dxPct =
        nx * 92 +
        (nx === 0
          ? row % 2 === 0
            ? -38
            : 38
          : (col * 3 + row) % 2 === 0
            ? 24
            : -20);
      const dyPct =
        ny * 114 +
        (ny === 0
          ? col % 2 === 0
            ? -44
            : 44
          : (col + row * 2) % 2 === 0
            ? 26
            : -22);
      const rotDeg =
        nx * 16 + ny * 11 + ((col + row) % 2 === 0 ? 15 : -15);
      const dist = Math.hypot(nx, ny);
      const delayMs = Math.round(dist * 42 + ((col + row) % 3) * 18);
      shards.push({
        col,
        row,
        dx: `${dxPct}%`,
        dy: `${dyPct}%`,
        rot: `${rotDeg}deg`,
        delay: `${delayMs}ms`,
      });
    }
  }
  return shards;
})();

export interface FrontendPreviewProps {
  config: SliderConfig;
  activeIndex: number;
  onSelectSlide: (index: number) => void;
}

/**
 * Standalone Frontend Preview Module.
 * Supports 6 slide/banner archetypes, 10 layout modes, and 8 Master Slider GPU transitions.
 * Zero dependency on the Compose Builder.
 */
export default function FrontendPreview(props: FrontendPreviewProps) {
  const [isPaused, setIsPaused] = createSignal(false);
  const [failedImages, setFailedImages] = createSignal<Record<string, boolean>>({});
  const [videoPlaying, setVideoPlaying] = createSignal<Record<string, boolean>>({});
  const [leavingIndex, setLeavingIndex] = createSignal<number | null>(null);

  let pointerStartX: number | null = null;
  let pointerStartY: number | null = null;
  let leaveTimer: number | undefined;

  const slideCount = createMemo(() => props.config.slides.length);

  const safeIndex = createMemo(() => {
    const total = slideCount();
    if (total === 0) return 0;
    return Math.max(0, Math.min(props.activeIndex, total - 1));
  });

  let prevSlideIndex = untrack(safeIndex);

  createEffect(() => {
    const current = safeIndex();
    const transition = props.config.transition;
    const duration = props.config.durationMs;

    if (current !== prevSlideIndex) {
      const oldIdx = prevSlideIndex;
      prevSlideIndex = current;

      if (transition === 'disintegrate') {
        if (leaveTimer !== undefined) {
          window.clearTimeout(leaveTimer);
        }
        setLeavingIndex(oldIdx);
        leaveTimer = window.setTimeout(() => {
          setLeavingIndex((val) => (val === oldIdx ? null : val));
          leaveTimer = undefined;
        }, Math.max(250, duration) + 280);
      } else {
        setLeavingIndex(null);
      }
    } else if (transition !== 'disintegrate' && untrack(leavingIndex) !== null) {
      setLeavingIndex(null);
    }
  });

  onCleanup(() => {
    if (leaveTimer !== undefined) {
      window.clearTimeout(leaveTimer);
    }
  });

  const isTrackMode = createMemo(() => {
    const l = props.config.layout;
    return l === 'carousel' || l === 'cards-2' || l === 'cards-3';
  });

  function goTo(index: number) {
    const total = slideCount();
    if (total === 0) return;

    if (props.config.loop) {
      const normalized = ((index % total) + total) % total;
      props.onSelectSlide(normalized);
    } else {
      const clamped = Math.max(0, Math.min(index, total - 1));
      props.onSelectSlide(clamped);
    }
  }

  function goNext() {
    goTo(safeIndex() + 1);
  }

  function goPrev() {
    goTo(safeIndex() - 1);
  }

  createEffect(() => {
    const shouldPlay =
      props.config.autoplay && !isPaused() && slideCount() > 1;

    if (!shouldPlay) {
      return;
    }

    const interval = Math.max(1500, props.config.intervalMs);
    const timer = window.setInterval(() => {
      const total = slideCount();
      if (total <= 1) return;
      const current = safeIndex();
      if (!props.config.loop && current >= total - 1) {
        return;
      }
      goTo(current + 1);
    }, interval);

    onCleanup(() => window.clearInterval(timer));
  });

  function handleKeyDown(event: KeyboardEvent) {
    const isVertical = props.config.layout === 'vertical';
    if (event.key === 'ArrowRight' || (isVertical && event.key === 'ArrowDown')) {
      event.preventDefault();
      goNext();
    } else if (event.key === 'ArrowLeft' || (isVertical && event.key === 'ArrowUp')) {
      event.preventDefault();
      goPrev();
    } else if (event.key === 'Home') {
      event.preventDefault();
      goTo(0);
    } else if (event.key === 'End') {
      event.preventDefault();
      goTo(slideCount() - 1);
    }
  }

  function handlePointerDown(event: PointerEvent) {
    const target = event.target as HTMLElement | null;
    if (target?.closest('a, button')) {
      return;
    }
    pointerStartX = event.clientX;
    pointerStartY = event.clientY;
  }

  function handlePointerUp(event: PointerEvent) {
    if (pointerStartX === null || pointerStartY === null) return;
    const dx = event.clientX - pointerStartX;
    const dy = event.clientY - pointerStartY;
    pointerStartX = null;
    pointerStartY = null;

    if (props.config.layout === 'vertical') {
      if (Math.abs(dy) > 42 && Math.abs(dy) > Math.abs(dx) * 1.2) {
        if (dy < 0) goNext();
        else goPrev();
      }
      return;
    }

    if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy) * 1.2) {
      if (dx < 0) goNext();
      else goPrev();
    }
  }

  function markImageError(slideId: string) {
    setFailedImages((prev) => ({...prev, [slideId]: true}));
  }

  function getSlideRoleClass(index: number): Record<string, boolean> {
    const total = slideCount();
    const current = safeIndex();
    const prevIdx = (current - 1 + total) % total;
    const nextIdx = (current + 1) % total;
    const next2Idx = (current + 2) % total;

    return {
      'is-active': index === current,
      'is-leaving':
        props.config.transition === 'disintegrate' &&
        leavingIndex() === index &&
        index !== current,
      'is-prev': total > 1 && index === prevIdx && index !== current,
      'is-next': total > 1 && index === nextIdx && index !== current,
      'is-next-2':
        total > 2 &&
        index === next2Idx &&
        index !== current &&
        index !== prevIdx,
    };
  }

  function renderDisintegrateShards(slide: SlideItem, index: number) {
    return (
      <Show
        when={
          props.config.transition === 'disintegrate' &&
          leavingIndex() === index &&
          index !== safeIndex() &&
          !failedImages()[slide.id] &&
          slide.imageUrl.trim().length > 0
        }
      >
        <div class="fp-shard-grid" aria-hidden="true">
          <For each={DISINTEGRATE_SHARDS}>
            {(shard) => (
              <div
                class="fp-shard-tile"
                style={{
                  '--col': String(shard.col),
                  '--row': String(shard.row),
                  '--dx': shard.dx,
                  '--dy': shard.dy,
                  '--rot': shard.rot,
                  '--delay': shard.delay,
                }}
              >
                <img
                  class="fp-shard-img"
                  src={slide.imageUrl}
                  alt=""
                  width={1600}
                  height={900}
                  decoding="sync"
                  referrerPolicy="no-referrer"
                  style={{'object-position': slide.focalPoint}}
                />
              </div>
            )}
          </For>
        </div>
      </Show>
    );
  }

  const magazineSlides = createMemo(() => {
    const slides = props.config.slides;
    const total = slides.length;
    if (total === 0) return [];
    const current = safeIndex();
    const indices = [current];
    if (total > 1) indices.push((current + 1) % total);
    if (total > 2) indices.push((current + 2) % total);
    return indices.map((idx, pos) => ({
      slide: slides[idx],
      idx,
      isLead: pos === 0,
    }));
  });

  const aspectValue = createMemo(() =>
    props.config.aspectRatio.replace('/', ' / '),
  );

  const trackTransform = createMemo(() => {
    const layout = props.config.layout;
    const total = slideCount();
    const idx = safeIndex();

    if (layout === 'cards-2') {
      const clampedIdx = Math.min(idx, Math.max(0, total - 2));
      return `translate3d(calc(-${clampedIdx} * (50% + 8px)), 0, 0)`;
    }
    if (layout === 'cards-3') {
      const clampedIdx = Math.min(idx, Math.max(0, total - 3));
      return `translate3d(calc(-${clampedIdx} * (33.3333% + 5.333px)), 0, 0)`;
    }
    return `translate3d(calc(-${idx} * (68% + 8px)), 0, 0)`;
  });

  function renderHeading(slide: SlideItem, isFirst: boolean) {
    return (
      <Show
        when={isFirst}
        fallback={<h2 class="fp-heading">{slide.headline}</h2>}
      >
        <h1 class="fp-heading">{slide.headline}</h1>
      </Show>
    );
  }

  function renderMedia(slide: SlideItem, isFirst: boolean) {
    const isBroken = () => Boolean(failedImages()[slide.id]);

    return (
      <div class="fp-media-frame">
        <Show
          when={!isBroken() && slide.imageUrl.trim().length > 0}
          fallback={
            <div class="fp-media-fallback">
              <span>{slide.headline || 'Image preview unavailable'}</span>
            </div>
          }
        >
          <img
            class="fp-media-img"
            src={slide.imageUrl}
            alt={slide.alt}
            width={1600}
            height={900}
            loading={isFirst ? 'eager' : 'lazy'}
            decoding={isFirst ? 'sync' : 'async'}
            fetchpriority={isFirst ? 'high' : 'auto'}
            referrerPolicy="no-referrer"
            style={{'object-position': slide.focalPoint}}
            onError={() => markImageError(slide.id)}
          />
        </Show>
      </div>
    );
  }

  function renderCtas(slide: SlideItem) {
    const hasPrimary = slide.ctaLabel.trim().length > 0;
    const hasSecondary = Boolean(slide.secondaryCtaLabel?.trim().length);
    if (!hasPrimary && !hasSecondary) return null;

    return (
      <div class="fp-cta-row">
        <Show when={hasPrimary}>
          <a
            class="fp-cta"
            href={slide.ctaHref || '#'}
            onClick={(e) => {
              if (slide.ctaHref.startsWith('#')) {
                e.preventDefault();
              }
            }}
          >
            {slide.ctaLabel}
          </a>
        </Show>
        <Show when={hasSecondary}>
          <a
            class="fp-cta-secondary"
            href={slide.ctaHref || '#'}
            onClick={(e) => {
              if (slide.ctaHref.startsWith('#')) {
                e.preventDefault();
              }
            }}
          >
            {slide.secondaryCtaLabel}
          </a>
        </Show>
      </div>
    );
  }

  function renderSlideInner(slide: SlideItem, index: number) {
    const isFirst = index === 0;
    let videoEl: HTMLVideoElement | undefined;

    if (slide.kind === 'image-only') {
      return renderMedia(slide, isFirst);
    }

    if (slide.kind === 'split') {
      return (
        <div
          class="fp-split-grid"
          classList={{'is-media-left': slide.align === 'right'}}
        >
          <div class={`fp-split-copy fp-anim-${slide.layerAnimation}`}>
            <Show when={slide.kicker.trim().length > 0}>
              <p class="fp-kicker">{slide.kicker}</p>
            </Show>
            {renderHeading(slide, isFirst)}
            <Show when={slide.secondaryMeta?.trim().length}>
              <p class="fp-secondary-meta">{slide.secondaryMeta}</p>
            </Show>
            <Show when={slide.description.trim().length > 0}>
              <p class="fp-desc">{slide.description}</p>
            </Show>
            {renderCtas(slide)}
          </div>
          <div class="fp-split-media">{renderMedia(slide, isFirst)}</div>
        </div>
      );
    }

    if (slide.kind === 'testimonial') {
      return (
        <>
          {renderMedia(slide, isFirst)}
          <div
            class="fp-scrim"
            style={{'--fp-scrim': (slide.scrimStrength / 100).toFixed(2)}}
          />
          <div
            class={`fp-content fp-kind-testimonial fp-align-${slide.align} fp-anim-${slide.layerAnimation}`}
          >
            <div class="fp-quote-box">
              <Show when={slide.kicker.trim().length > 0}>
                <p class="fp-kicker">{slide.kicker}</p>
              </Show>
              <blockquote class="fp-blockquote">
                “{slide.headline}”
              </blockquote>
              <div class="fp-quote-footer">
                <div class="fp-author-block">
                  <span class="fp-author-name">
                    {slide.authorName || 'Verified Customer'}
                  </span>
                  <Show when={slide.secondaryMeta?.trim().length}>
                    <span class="fp-author-role">{slide.secondaryMeta}</span>
                  </Show>
                </div>
                {renderCtas(slide)}
              </div>
            </div>
          </div>
        </>
      );
    }

    if (slide.kind === 'video') {
      const hasVideo = Boolean(slide.mediaUrl?.trim().length);
      const isPlaying = () => videoPlaying()[slide.id] ?? true;

      const toggleVideoPlayback = () => {
        if (!videoEl) return;
        if (videoEl.paused) {
          void videoEl.play();
          setVideoPlaying((prev) => ({...prev, [slide.id]: true}));
        } else {
          videoEl.pause();
          setVideoPlaying((prev) => ({...prev, [slide.id]: false}));
        }
      };

      return (
        <>
          <div class="fp-media-frame">
            {renderMedia(slide, isFirst)}
            <Show when={hasVideo}>
              <video
                ref={videoEl}
                class="fp-media-video"
                src={slide.mediaUrl}
                poster={slide.imageUrl}
                autoplay
                muted
                loop
                playsinline
                preload="metadata"
              />
            </Show>
          </div>
          <div
            class="fp-scrim"
            style={{'--fp-scrim': (slide.scrimStrength / 100).toFixed(2)}}
          />
          <div
            class={`fp-content fp-kind-video fp-align-${slide.align} fp-anim-${slide.layerAnimation}`}
          >
            <div class="fp-content-inner">
              <Show when={slide.kicker.trim().length > 0}>
                <p class="fp-kicker">{slide.kicker}</p>
              </Show>
              {renderHeading(slide, isFirst)}
              <Show when={slide.description.trim().length > 0}>
                <p class="fp-desc">{slide.description}</p>
              </Show>
              <div class="fp-cta-row">
                {renderCtas(slide)}
                <Show when={hasVideo}>
                  <button
                    type="button"
                    class="fp-video-btn"
                    onClick={toggleVideoPlayback}
                  >
                    {isPlaying() ? 'Pause Video' : 'Play Video'}
                  </button>
                </Show>
              </div>
            </div>
          </div>
        </>
      );
    }

    return (
      <>
        {renderMedia(slide, isFirst)}
        <div
          class="fp-scrim"
          style={{'--fp-scrim': (slide.scrimStrength / 100).toFixed(2)}}
        />
        <div
          class={`fp-content fp-kind-${slide.kind} fp-align-${slide.align} fp-anim-${slide.layerAnimation}`}
        >
          <div class="fp-content-inner">
            <Show when={slide.kicker.trim().length > 0}>
              <p class="fp-kicker">{slide.kicker}</p>
            </Show>
            <Show when={slide.kind === 'promo'}>
              <span class="fp-promo-rule" aria-hidden="true" />
            </Show>
            {renderHeading(slide, isFirst)}
            <Show when={slide.secondaryMeta?.trim().length}>
              <p class="fp-secondary-meta">{slide.secondaryMeta}</p>
            </Show>
            <Show when={slide.description.trim().length > 0}>
              <p class="fp-desc">{slide.description}</p>
            </Show>
            {renderCtas(slide)}
          </div>
        </div>
      </>
    );
  }

  return (
    <div class="fp-shell">
      <Show
        when={slideCount() > 0}
        fallback={
          <div class="fp-empty-stage">
            No slides configured. Add a slide in Compose Mode to preview.
          </div>
        }
      >
        <section
          class={`fp-carousel fp-layout-${props.config.layout} fp-fx-${props.config.transition}`}
          aria-roledescription="carousel"
          aria-label={props.config.title}
          tabindex={0}
          style={{
            '--fp-aspect': aspectValue(),
            '--fp-duration': `${props.config.durationMs}ms`,
            '--fp-interval': `${props.config.intervalMs}ms`,
          }}
          onKeyDown={handleKeyDown}
          onPointerDown={handlePointerDown}
          onPointerUp={handlePointerUp}
          onMouseEnter={() => {
            if (props.config.pauseOnHover) setIsPaused(true);
          }}
          onMouseLeave={() => {
            if (props.config.pauseOnHover) setIsPaused(false);
          }}
          onFocusIn={() => setIsPaused(true)}
          onFocusOut={() => setIsPaused(false)}
        >
          <div class="fp-viewport">
            <Show
              when={
                props.config.showProgress &&
                props.config.autoplay &&
                slideCount() > 1
              }
            >
              <div class="fp-progress-track" aria-hidden="true">
                <For each={[safeIndex()]}>
                  {() => (
                    <div
                      class="fp-progress-fill is-running"
                      classList={{'is-paused': isPaused()}}
                    />
                  )}
                </For>
              </div>
            </Show>

            <Show
              when={props.config.layout === 'bento-split'}
              fallback={
                <Show
                  when={props.config.layout === 'tab-bar'}
                  fallback={
                    <Show
                      when={props.config.layout === 'magazine-grid'}
                      fallback={
                        <Show
                          when={isTrackMode()}
                          fallback={
                            <For each={props.config.slides}>
                              {(slide, idx) => (
                                <article
                                  class="fp-slide"
                                  classList={getSlideRoleClass(idx())}
                                  aria-hidden={idx() !== safeIndex()}
                                  onClick={() => {
                                    if (
                                      (props.config.layout === 'center-stage' ||
                                        props.config.layout === 'stacked-deck') &&
                                      idx() !== safeIndex()
                                    ) {
                                      goTo(idx());
                                    }
                                  }}
                                >
                                  {renderSlideInner(slide, idx())}
                                  {renderDisintegrateShards(slide, idx())}
                                </article>
                              )}
                            </For>
                          }
                        >
                          <div class="fp-track-viewport">
                            <div
                              class="fp-track-carousel"
                              style={{transform: trackTransform()}}
                            >
                              <For each={props.config.slides}>
                                {(slide, idx) => (
                                  <article
                                    class="fp-carousel-card"
                                    classList={{
                                      'is-active': idx() === safeIndex(),
                                    }}
                                    aria-hidden={idx() !== safeIndex()}
                                    onClick={() => goTo(idx())}
                                  >
                                    {renderSlideInner(slide, idx())}
                                  </article>
                                )}
                              </For>
                            </div>
                          </div>
                        </Show>
                      }
                    >
                      <div class="fp-magazine-grid">
                        <For each={magazineSlides()}>
                          {(entry) => (
                            <article
                              class="fp-mag-tile"
                              classList={{
                                'is-lead': entry.isLead,
                                'is-active': entry.isLead,
                              }}
                              onClick={() => {
                                if (!entry.isLead) goTo(entry.idx);
                              }}
                            >
                              {renderSlideInner(entry.slide, entry.idx)}
                            </article>
                          )}
                        </For>
                      </div>
                    </Show>
                  }
                >
                  <div class="fp-tabbar-shell">
                    <div class="fp-tabbar-stage">
                      <For each={props.config.slides}>
                        {(slide, idx) => (
                          <article
                            class="fp-slide"
                            classList={getSlideRoleClass(idx())}
                            aria-hidden={idx() !== safeIndex()}
                          >
                            {renderSlideInner(slide, idx())}
                            {renderDisintegrateShards(slide, idx())}
                          </article>
                        )}
                      </For>
                    </div>
                    <div
                      class="fp-tabbar-nav"
                      role="tablist"
                      aria-label="Integrated slide tabs"
                    >
                      <For each={props.config.slides}>
                        {(slide, idx) => (
                          <button
                            type="button"
                            role="tab"
                            class="fp-tabbar-btn"
                            classList={{'is-active': idx() === safeIndex()}}
                            aria-selected={idx() === safeIndex()}
                            onClick={() => goTo(idx())}
                          >
                            <span class="fp-tabbar-idx">
                              {String(idx() + 1).padStart(2, '0')} · {slide.kind}
                            </span>
                            <span class="fp-tabbar-title">
                              {slide.headline || slide.alt || `Image Slide ${idx() + 1}`}
                            </span>
                          </button>
                        )}
                      </For>
                    </div>
                  </div>
                </Show>
              }
            >
              <div class="fp-bento-shell">
                <div class="fp-bento-stage">
                  <For each={props.config.slides}>
                    {(slide, idx) => (
                      <article
                        class="fp-slide"
                        classList={getSlideRoleClass(idx())}
                        aria-hidden={idx() !== safeIndex()}
                      >
                        {renderSlideInner(slide, idx())}
                        {renderDisintegrateShards(slide, idx())}
                      </article>
                    )}
                  </For>
                </div>
                <div class="fp-bento-rail" role="list" aria-label="Slide selector">
                  <For each={props.config.slides}>
                    {(slide, idx) => (
                      <button
                        type="button"
                        class="fp-bento-item"
                        classList={{'is-active': idx() === safeIndex()}}
                        onClick={() => goTo(idx())}
                      >
                        <img
                          class="fp-bento-thumb"
                          src={slide.imageUrl}
                          alt=""
                          width={104}
                          height={72}
                          loading="lazy"
                          decoding="async"
                          referrerPolicy="no-referrer"
                        />
                        <span class="fp-bento-copy">
                          <span class="fp-bento-title">
                            {slide.headline || slide.alt || `Image Slide ${idx() + 1}`}
                          </span>
                          <span class="fp-bento-kind">{slide.kind}</span>
                        </span>
                      </button>
                    )}
                  </For>
                </div>
              </div>
            </Show>

            <Show when={props.config.showArrows && slideCount() > 1}>
              <button
                type="button"
                class="fp-arrow fp-arrow-prev"
                aria-label="Previous slide"
                disabled={!props.config.loop && safeIndex() === 0}
                onClick={goPrev}
              >
                <svg
                  width="18"
                  height="18"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  aria-hidden="true"
                >
                  <path d="m15 18-6-6 6-6" />
                </svg>
              </button>
              <button
                type="button"
                class="fp-arrow fp-arrow-next"
                aria-label="Next slide"
                disabled={!props.config.loop && safeIndex() === slideCount() - 1}
                onClick={goNext}
              >
                <svg
                  width="18"
                  height="18"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  aria-hidden="true"
                >
                  <path d="m9 18 6-6-6-6" />
                </svg>
              </button>
            </Show>
          </div>
        </section>

        <Show when={props.config.showDots && slideCount() > 1}>
          <div class="fp-controls-bar">
            <div class="fp-dots" role="tablist" aria-label="Slide pagination">
              <For each={props.config.slides}>
                {(slide, idx) => (
                  <button
                    type="button"
                    role="tab"
                    class="fp-dot"
                    classList={{'is-active': idx() === safeIndex()}}
                    aria-selected={idx() === safeIndex()}
                    aria-label={`Go to slide ${idx() + 1}: ${slide.headline || slide.alt || 'Image slide'}`}
                    onClick={() => goTo(idx())}
                  />
                )}
              </For>
            </div>
            <span class="fp-counter">
              {String(safeIndex() + 1).padStart(2, '0')} /{' '}
              {String(slideCount()).padStart(2, '0')}
            </span>
          </div>
        </Show>

        <Show
          when={
            props.config.showThumbnails &&
            props.config.layout !== 'bento-split' &&
            props.config.layout !== 'tab-bar' &&
            slideCount() > 1
          }
        >
          <div class="fp-thumbs" role="list" aria-label="Slide thumbnails">
            <For each={props.config.slides}>
              {(slide, idx) => (
                <button
                  type="button"
                  class="fp-thumb-btn"
                  classList={{'is-active': idx() === safeIndex()}}
                  onClick={() => goTo(idx())}
                >
                  <img
                    class="fp-thumb-img"
                    src={slide.imageUrl}
                    alt=""
                    width={112}
                    height={72}
                    loading="lazy"
                    decoding="async"
                    referrerPolicy="no-referrer"
                  />
                  <span class="fp-thumb-copy">
                    <span class="fp-thumb-title">
                      {slide.headline || slide.alt || `Image Slide ${idx() + 1}`}
                    </span>
                    <span class="fp-thumb-kind">{slide.kind}</span>
                  </span>
                </button>
              )}
            </For>
          </div>
        </Show>
      </Show>
    </div>
  );
}
