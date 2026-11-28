import { render } from 'solid-js/web';
import { createEffect, createSignal } from 'solid-js';
import ComposeBuilder from '../slider-builder/slider-builder/ComposeBuilder';
import FrontendPreview from '../slider-builder/slider-preview/FrontendPreview';
import { createInitialSliderConfig } from '../slider-builder/slider-core/types';
import './workspace.css';

/**
 * Seed comes from resources/views/banner-slider/edit.stempler.php:
 *   <script type="application/json" id="bsSeed">…SliderConfig…</script>
 * `null` (new slider) falls back to the bundled demo config so the canvas is
 * never empty on first open.
 */
function readSeed() {
  const el = document.getElementById('bsSeed');
  if (el) {
    try {
      const parsed = JSON.parse(el.textContent || 'null');
      if (parsed && typeof parsed === 'object' && Array.isArray(parsed.slides)) {
        return parsed;
      }
    } catch (err) {
      // Malformed seed → fall through to the demo config.
    }
  }
  return createInitialSliderConfig();
}

function Workspace() {
  const [config, setConfig] = createSignal(readSeed());
  const [activeIndex, setActiveIndex] = createSignal(0);

  // Keep the hidden `name="config"` field in sync so the existing
  // POST /dashboard/banner-slider[/update/{id}] handler stores what is on screen.
  createEffect(() => {
    const input = document.getElementById('bsConfig');
    if (input) {
      input.value = JSON.stringify(config());
    }
  });

  const seoSummary = () => {
    const slides = config().slides;
    if (!slides.length) return '0 slides';
    const ready = slides.every(
      (s) =>
        String(s.alt || '').trim().length >= 8 &&
        String(s.headline || '').trim().length > 0,
    );
    return ready
      ? `${slides.length} slides indexed`
      : 'Alt/Headline review';
  };

  // The dashboard edit page manages exactly one slider per table row, so the
  // builder's "Banner Collection" is pinned to a single entry: templates
  // replace the current config, delete is a no-op (the button is disabled
  // by ComposeBuilder when banners.length <= 1).
  const handleCreateBanner = (next) => {
    setConfig(next);
    setActiveIndex(0);
  };

  return (
    <div class="bs-workspace">
      <section class="bs-module" aria-label="Compose Builder">
        <div class="bs-module-bar">
          <h2 class="bs-module-label">01. Compose Builder</h2>
          <span class="bs-module-path">modules/slider-builder</span>
        </div>
        <ComposeBuilder
          banners={[config()]}
          activeBannerId={config().id}
          config={config()}
          activeIndex={activeIndex()}
          onSelectBanner={() => undefined}
          onCreateBanner={handleCreateBanner}
          onDeleteBanner={() => undefined}
          onSelectSlide={setActiveIndex}
          onUpdateConfig={setConfig}
        />
      </section>

      <section class="bs-module" aria-label="Frontend Preview">
        <div class="bs-module-bar">
          <h2 class="bs-module-label">02. Frontend Preview</h2>
          <span class="bs-module-path">live · autoplay</span>
        </div>

        <div class="bs-preview-stage">
          <FrontendPreview
            config={config()}
            activeIndex={activeIndex()}
            onSelectSlide={setActiveIndex}
          />

          <div class="bs-cwv">
            <div class="bs-cwv-item">
              <span class="bs-cwv-label">Layout Mode</span>
              <span class="bs-cwv-value">
                {config().layout} ({config().aspectRatio})
              </span>
            </div>
            <div class="bs-cwv-item">
              <span class="bs-cwv-label">Hero LCP Image</span>
              <span class="bs-cwv-value">eager · fetchpriority=high</span>
            </div>
            <div class="bs-cwv-item">
              <span class="bs-cwv-label">Active Transition</span>
              <span class="bs-cwv-value">
                {config().transition} ({config().durationMs}ms)
              </span>
            </div>
            <div class="bs-cwv-item">
              <span class="bs-cwv-label">Semantic SEO</span>
              <span class="bs-cwv-value">{seoSummary()}</span>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}

const root = document.getElementById('bsBuilder');
if (root) {
  render(() => <Workspace />, root);
}

export { Workspace };
