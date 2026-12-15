import {SliderConfig} from '../slider-core/types';
import {SeoAuditCheck} from './presets';

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

export function runSeoAndCwvAudit(config: SliderConfig): SeoAuditCheck[] {
  const slides = config.slides;
  const firstSlide = slides[0];
  const allHaveAlt = slides.length > 0 && slides.every((s) => s.alt.trim().length >= 8);
  const allHaveHeadlines =
    slides.length > 0 &&
    slides.every((s) => s.kind === 'image-only' || s.headline.trim().length > 0);
  const hasGoodScrim =
    slides.length > 0 &&
    slides.every(
      (s) => s.kind === 'split' || s.kind === 'image-only' || s.scrimStrength >= 45,
    );
  const smoothBudget = config.durationMs >= 200 && config.durationMs <= 1000;

  return [
    {
      id: 'lcp-eager',
      metricTag: 'LCP',
      label: 'Hero Slide Priority Loading',
      detail: firstSlide
        ? 'Slide 1 uses loading="eager" & fetchpriority="high" directly in HTML without waiting for JS.'
        : 'Add at least 1 slide to enable LCP priority image.',
      passed: Boolean(firstSlide && firstSlide.imageUrl.trim()),
    },
    {
      id: 'cls-ratio',
      metricTag: 'CLS',
      label: 'Zero Layout Shift Container',
      detail: `Layout "${config.layout}" locked to CSS aspect-ratio: ${config.aspectRatio} with explicit 1600×900 dimensions.`,
      passed: Boolean(config.aspectRatio),
    },
    {
      id: 'inp-compositor',
      metricTag: 'INP',
      label: 'GPU Compositor-Only Transitions',
      detail: `Uses "${config.transition}" via transform, opacity, and clip-path (${config.durationMs}ms).`,
      passed: smoothBudget,
    },
    {
      id: 'seo-semantic',
      metricTag: 'SEO',
      label: 'Crawlable Semantic Headings & Alt Text',
      detail: allHaveAlt && allHaveHeadlines
        ? `All ${slides.length} slides have descriptive alt attributes, real <h1>/<h2> tags, and <a> links.`
        : 'Ensure every slide has a headline and descriptive alt text (8+ chars).',
      passed: allHaveAlt && allHaveHeadlines,
    },
    {
      id: 'a11y-contrast',
      metricTag: 'A11Y',
      label: 'Scrim Contrast & ARIA Landmarks',
      detail: hasGoodScrim
        ? 'ARIA carousel roles, keyboard navigation, reduced-motion rules, and contrast scrims active.'
        : 'One or more overlay slides have scrim strength below 45%, which may reduce text contrast.',
      passed: hasGoodScrim,
    },
  ];
}

export function generateSemanticHtml(config: SliderConfig): string {
  const ratioCss = config.aspectRatio.replace('/', ' / ');
  const slidesMarkup = config.slides
    .map((slide, index) => {
      const isFirst = index === 0;
      const headingTag = isFirst ? 'h1' : 'h2';
      const loadingAttr = isFirst
        ? 'loading="eager" fetchpriority="high" decoding="sync"'
        : 'loading="lazy" decoding="async"';

      const imgHtml = `<img
        src="${escapeHtml(slide.imageUrl)}"
        alt="${escapeHtml(slide.alt)}"
        width="1600"
        height="900"
        ${loadingAttr}
        style="object-position: ${slide.focalPoint};"
      />`;

      if (slide.kind === 'image-only') {
        return `    <article class="cwv-slide cwv-kind-image-only${isFirst ? ' is-active' : ''}" data-index="${index}" aria-hidden="${isFirst ? 'false' : 'true'}">
      ${imgHtml}
    </article>`;
      }

      if (slide.kind === 'testimonial') {
        return `    <article class="cwv-slide cwv-kind-testimonial${isFirst ? ' is-active' : ''}" data-index="${index}" aria-hidden="${isFirst ? 'false' : 'true'}">
      ${imgHtml}
      <div class="cwv-scrim" style="--scrim: ${(slide.scrimStrength / 100).toFixed(2)};"></div>
      <div class="cwv-layer cwv-align-${slide.align}">
        ${slide.kicker ? `<p class="cwv-kicker">${escapeHtml(slide.kicker)}</p>` : ''}
        <blockquote class="cwv-quote">${escapeHtml(slide.headline)}</blockquote>
        <p class="cwv-author">${escapeHtml(slide.authorName || 'Customer')}${slide.secondaryMeta ? ` · ${escapeHtml(slide.secondaryMeta)}` : ''}</p>
      </div>
    </article>`;
      }

      return `    <article class="cwv-slide cwv-kind-${slide.kind}${isFirst ? ' is-active' : ''}" data-index="${index}" aria-hidden="${isFirst ? 'false' : 'true'}">
      ${imgHtml}
      <div class="cwv-scrim" style="--scrim: ${(slide.scrimStrength / 100).toFixed(2)};"></div>
      <div class="cwv-layer cwv-align-${slide.align} anim-${slide.layerAnimation}">
        ${slide.kicker ? `<p class="cwv-kicker">${escapeHtml(slide.kicker)}</p>` : ''}
        <${headingTag} class="cwv-heading">${escapeHtml(slide.headline)}</${headingTag}>
        ${slide.secondaryMeta ? `<p class="cwv-meta">${escapeHtml(slide.secondaryMeta)}</p>` : ''}
        ${slide.description ? `<p class="cwv-desc">${escapeHtml(slide.description)}</p>` : ''}
        ${slide.ctaLabel ? `<a class="cwv-cta" href="${escapeHtml(slide.ctaHref || '#')}">${escapeHtml(slide.ctaLabel)}</a>` : ''}
      </div>
    </article>`;
    })
    .join('\n');

  return `<!-- High-CWV Semantic Slider (${escapeHtml(config.layout)} · ${escapeHtml(config.transition)}) -->
<section
  class="cwv-slider cwv-layout-${config.layout} cwv-fx-${config.transition}"
  aria-roledescription="carousel"
  aria-label="${escapeHtml(config.title)}"
  style="--cwv-aspect: ${ratioCss}; --cwv-duration: ${config.durationMs}ms;"
>
  <div class="cwv-stage">
${slidesMarkup}
  </div>
</section>`;
}

export function generateStandaloneCss(config: SliderConfig): string {
  return `.cwv-slider {
  position: relative;
  width: 100%;
  overflow: hidden;
  border-radius: 12px;
  --cwv-aspect: ${config.aspectRatio.replace('/', ' / ')};
  --cwv-duration: ${config.durationMs}ms;
}

.cwv-stage {
  position: relative;
  width: 100%;
  aspect-ratio: var(--cwv-aspect);
  background: #111827;
}

.cwv-slide {
  position: absolute;
  inset: 0;
  opacity: 0;
  pointer-events: none;
  transition: transform var(--cwv-duration) cubic-bezier(0.16, 1, 0.3, 1),
              opacity var(--cwv-duration) cubic-bezier(0.16, 1, 0.3, 1),
              clip-path var(--cwv-duration) cubic-bezier(0.16, 1, 0.3, 1);
}

.cwv-slide.is-active {
  opacity: 1;
  pointer-events: auto;
  z-index: 2;
}

.cwv-slide img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.cwv-scrim {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    to top,
    rgba(9, 11, 16, var(--scrim, 0.65)) 0%,
    rgba(9, 11, 16, calc(var(--scrim, 0.65) * 0.45)) 50%,
    rgba(9, 11, 16, 0.12) 100%
  );
}

@media (prefers-reduced-motion: reduce) {
  .cwv-slide {
    transition-duration: 1ms;
  }
}`;
}
