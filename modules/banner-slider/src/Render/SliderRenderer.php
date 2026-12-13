<?php

declare(strict_types=1);

namespace Modules\BannerSlider\Render;

/**
 * Port server-side của slider-builder `FrontendPreview.tsx`.
 *
 * Sinh HTML đúng cấu trúc mà SolidJS render ra (initial activeIndex = 0),
 * toàn bộ state machine chuyển slide (autoplay, role classes, track transform,
 * magazine reorder, disintegrate shards…) chạy bằng `public/js/slider.js`.
 *
 * CSS: `public/css/slider.css` (bản copy FrontendPreview.css + block token).
 */
final class SliderRenderer
{
    /** Tránh lặp <link>/<script> khi trang nhúng nhiều slider. */
    private static bool $assetsEmitted = false;
    private static bool $scriptEmitted = false;

    private const LAYOUTS = [
        'hero', 'carousel', 'cards-2', 'cards-3', 'center-stage',
        'bento-split', 'vertical', 'stacked-deck', 'magazine-grid', 'tab-bar',
    ];

    private const TRANSITIONS = [
        'slide', 'fade', 'scale', 'mask', 'flow', 'kenburns', 'parallax', 'disintegrate',
    ];

    private const KINDS = ['hero', 'split', 'promo', 'video', 'testimonial', 'image-only'];

    private const ALIGNS = ['left', 'center', 'right'];

    private const FOCALS = ['center', 'top', 'bottom', 'left', 'right'];

    private const ANIMS = ['rise', 'slide-left', 'wipe', 'none'];

    private const ASPECTS = ['16/9', '21/9', '16/10', '4/3'];

    /**
     * @param array<string, mixed> $config SliderConfig (không cần key `slides`)
     * @param array<int, array<string, mixed>> $slides Các SlideItem đã parse từ slider_slides.config
     */
    public function render(array $config, array $slides): string
    {
        $slides = array_values(array_filter($slides, static fn ($s): bool => is_array($s)));
        if ($slides === []) {
            return '';
        }

        $cfg = $this->normalizeConfig($config);
        $layout = $cfg['layout'];
        $transition = $cfg['transition'];
        $total = count($slides);
        $cur = 0;

        $out = '';
        if (!self::$assetsEmitted) {
            self::$assetsEmitted = true;
            $out .= '<link rel="stylesheet" href="/css/slider.css">' . "\n";
        }

        $out .= '<div class="fp-shell">' . "\n";
        $out .= '  <section class="fp-carousel fp-layout-' . self::e($layout)
            . ' fp-fx-' . self::e($transition) . '"'
            . ' aria-roledescription="carousel"'
            . ' aria-label="' . self::e($cfg['title']) . '"'
            . ' tabindex="0"'
            . ' data-fp-config="' . self::e($this->jsConfig($cfg)) . '"'
            . ' style="--fp-aspect: ' . self::e(str_replace('/', ' / ', $cfg['aspectRatio']))
            . '; --fp-duration: ' . (int) $cfg['durationMs'] . 'ms'
            . '; --fp-interval: ' . (int) $cfg['intervalMs'] . 'ms;">' . "\n";
        $out .= '    <div class="fp-viewport">' . "\n";

        if ($cfg['showProgress'] && $cfg['autoplay'] && $total > 1) {
            $out .= '      <div class="fp-progress-track" aria-hidden="true">'
                . '<div class="fp-progress-fill is-running"></div></div>' . "\n";
        }

        $out .= $this->renderBody($cfg, $slides);

        if ($cfg['showArrows'] && $total > 1) {
            $out .= $this->renderArrows($cfg, $cur, $total);
        }

        $out .= '    </div>' . "\n";
        $out .= '  </section>' . "\n";

        if ($cfg['showDots'] && $total > 1) {
            $out .= $this->renderControls($slides, $cur, $total);
        }

        if ($cfg['showThumbnails'] && $layout !== 'bento-split' && $layout !== 'tab-bar' && $total > 1) {
            $out .= $this->renderThumbs($slides, $cur);
        }

        $out .= '</div>' . "\n";
        $out .= $this->assetsScript();

        return $out;
    }

    /** Reset cờ static — dùng cho test. */
    public static function resetAssets(): void
    {
        self::$assetsEmitted = false;
        self::$scriptEmitted = false;
    }

    private function assetsScript(): string
    {
        if (self::$scriptEmitted) {
            return '';
        }
        self::$scriptEmitted = true;

        return '<script src="/js/slider.js" defer></script>' . "\n";
    }

    /** @param array<string, mixed> $cfg @param array<int, array<string, mixed>> $slides */
    private function renderBody(array $cfg, array $slides): string
    {
        $layout = $cfg['layout'];
        $total = count($slides);
        $cur = 0;

        if ($layout === 'bento-split') {
            $html = '      <div class="fp-bento-shell">' . "\n";
            $html .= '        <div class="fp-bento-stage">' . "\n";
            foreach ($slides as $idx => $slide) {
                $html .= $this->renderSlideArticle($slide, $idx, $cur, $total, $cfg, 'fp-slide');
            }
            $html .= '        </div>' . "\n";
            $html .= '        <div class="fp-bento-rail" role="list" aria-label="Slide selector">' . "\n";
            foreach ($slides as $idx => $slide) {
                $html .= $this->renderNavItem('fp-bento-item', $idx, $cur, $this->slideTitle($slide, $idx), $slide);
            }
            $html .= '        </div>' . "\n";
            $html .= '      </div>' . "\n";

            return $html;
        }

        if ($layout === 'tab-bar') {
            $html = '      <div class="fp-tabbar-shell">' . "\n";
            $html .= '        <div class="fp-tabbar-stage">' . "\n";
            foreach ($slides as $idx => $slide) {
                $html .= $this->renderSlideArticle($slide, $idx, $cur, $total, $cfg, 'fp-slide');
            }
            $html .= '        </div>' . "\n";
            $html .= '        <div class="fp-tabbar-nav" role="tablist" aria-label="Integrated slide tabs">' . "\n";
            foreach ($slides as $idx => $slide) {
                $html .= '          <button type="button" role="tab" class="fp-tabbar-btn'
                    . ($idx === $cur ? ' is-active' : '') . '"'
                    . ' aria-selected="' . ($idx === $cur ? 'true' : 'false') . '"'
                    . ' data-idx="' . $idx . '">'
                    . '<span class="fp-tabbar-idx">' . self::e($this->p2($idx + 1)) . ' · '
                    . self::e((string) $slide['kind']) . '</span>'
                    . '<span class="fp-tabbar-title">' . self::e($this->slideTitle($slide, $idx)) . '</span>'
                    . '</button>' . "\n";
            }
            $html .= '        </div>' . "\n";
            $html .= '      </div>' . "\n";

            return $html;
        }

        if ($layout === 'magazine-grid') {
            $html = '      <div class="fp-magazine-grid">' . "\n";
            $visible = min(3, $total);
            foreach ($slides as $idx => $slide) {
                $shown = $idx < $visible;
                $isLead = $idx === $cur;
                $html .= '        <article class="fp-mag-tile'
                    . ($isLead ? ' is-lead is-active' : '')
                    . '" data-idx="' . $idx . '"'
                    . ($shown ? '' : ' style="display:none"') . '>'
                    . $this->renderSlideInner($slide, $idx)
                    . '</article>' . "\n";
            }
            $html .= '      </div>' . "\n";

            return $html;
        }

        if (in_array($layout, ['carousel', 'cards-2', 'cards-3'], true)) {
            $step = match ($layout) {
                'cards-2' => 'calc(-0 * (50% + 8px))',
                'cards-3' => 'calc(-0 * (33.3333% + 5.333px))',
                default => 'calc(-0 * (68% + 8px))',
            };
            $html = '      <div class="fp-track-viewport">' . "\n";
            $html .= '        <div class="fp-track-carousel" style="transform: translate3d(' . $step . ', 0, 0);">' . "\n";
            foreach ($slides as $idx => $slide) {
                $html .= '          <article class="fp-carousel-card'
                    . ($idx === $cur ? ' is-active' : '') . '"'
                    . ' data-idx="' . $idx . '"'
                    . ' aria-hidden="' . ($idx === $cur ? 'false' : 'true') . '">'
                    . $this->renderSlideInner($slide, $idx)
                    . '</article>' . "\n";
            }
            $html .= '        </div>' . "\n";
            $html .= '      </div>' . "\n";

            return $html;
        }

        // Layout mặc định: hero / center-stage / vertical / stacked-deck
        $html = '';
        foreach ($slides as $idx => $slide) {
            $html .= $this->renderSlideArticle($slide, $idx, $cur, $total, $cfg, 'fp-slide');
        }

        return $html;
    }

    /**
     * <article class="fp-slide …"> với role classes y hệt getSlideRoleClass()
     * của FrontendPreview (is-active / is-prev / is-next / is-next-2).
     *
     * @param array<string, mixed> $slide
     * @param array<string, mixed> $cfg
     */
    private function renderSlideArticle(
        array $slide,
        int $idx,
        int $cur,
        int $total,
        array $cfg,
        string $baseClass,
    ): string {
        $prevIdx = ($cur - 1 + $total) % $total;
        $nextIdx = ($cur + 1) % $total;
        $next2Idx = ($cur + 2) % $total;

        $classes = [$baseClass];
        if ($idx === $cur) {
            $classes[] = 'is-active';
        }
        if ($total > 1 && $idx === $prevIdx && $idx !== $cur) {
            $classes[] = 'is-prev';
        }
        if ($total > 1 && $idx === $nextIdx && $idx !== $cur) {
            $classes[] = 'is-next';
        }
        if ($total > 2 && $idx === $next2Idx && $idx !== $cur && $idx !== $prevIdx) {
            $classes[] = 'is-next-2';
        }

        return '          <article class="' . self::e(implode(' ', $classes)) . '"'
            . ' data-idx="' . $idx . '"'
            . ' aria-hidden="' . ($idx === $cur ? 'false' : 'true') . '">'
            . $this->renderSlideInner($slide, $idx)
            . '</article>' . "\n";
    }

    /** @param array<string, mixed> $slide */
    private function renderSlideInner(array $slide, int $idx): string
    {
        $kind = $this->pick($slide['kind'] ?? 'hero', self::KINDS, 'hero');
        $align = $this->pick($slide['align'] ?? 'left', self::ALIGNS, 'left');
        $anim = $this->pick($slide['layerAnimation'] ?? 'rise', self::ANIMS, 'rise');
        $isFirst = $idx === 0;

        if ($kind === 'image-only') {
            return $this->renderMedia($slide, $isFirst);
        }

        if ($kind === 'split') {
            $mediaLeft = $align === 'right' ? ' is-media-left' : '';
            $html = '<div class="fp-split-grid' . $mediaLeft . '">' . "\n";
            $html .= '<div class="fp-split-copy fp-anim-' . self::e($anim) . '">';
            $html .= $this->conditional('<p class="fp-kicker">%s</p>', $slide['kicker'] ?? '');
            $html .= $this->renderHeading($slide, $isFirst);
            $html .= $this->conditional('<p class="fp-secondary-meta">%s</p>', $slide['secondaryMeta'] ?? '');
            $html .= $this->conditional('<p class="fp-desc">%s</p>', $slide['description'] ?? '');
            $html .= $this->renderCtas($slide);
            $html .= '</div>' . "\n";
            $html .= '<div class="fp-split-media">' . $this->renderMedia($slide, $isFirst) . '</div>' . "\n";
            $html .= '</div>';

            return $html;
        }

        if ($kind === 'testimonial') {
            $scrim = $this->scrim($slide);
            $author = trim((string) ($slide['authorName'] ?? '')) !== ''
                ? (string) $slide['authorName']
                : 'Verified Customer';
            $html = $this->renderMedia($slide, $isFirst);
            $html .= $scrim;
            $html .= '<div class="fp-content fp-kind-testimonial fp-align-' . self::e($align)
                . ' fp-anim-' . self::e($anim) . '">' . "\n";
            $html .= '<div class="fp-quote-box">';
            $html .= $this->conditional('<p class="fp-kicker">%s</p>', $slide['kicker'] ?? '');
            $html .= '<blockquote class="fp-blockquote">“' . self::e((string) ($slide['headline'] ?? '')) . '”</blockquote>';
            $html .= '<div class="fp-quote-footer"><div class="fp-author-block">';
            $html .= '<span class="fp-author-name">' . self::e($author) . '</span>';
            $html .= $this->conditional('<span class="fp-author-role">%s</span>', $slide['secondaryMeta'] ?? '');
            $html .= '</div>' . $this->renderCtas($slide) . '</div>';
            $html .= '</div></div>';

            return $html;
        }

        if ($kind === 'video') {
            $mediaUrl = trim((string) ($slide['mediaUrl'] ?? ''));
            $hasVideo = $mediaUrl !== '';
            $html = '<div class="fp-media-frame">' . "\n";
            $html .= $this->renderMedia($slide, $isFirst);
            if ($hasVideo) {
                $html .= '<video class="fp-media-video" src="' . self::e($mediaUrl) . '"'
                    . ' poster="' . self::e((string) ($slide['imageUrl'] ?? '')) . '"'
                    . ' autoplay muted loop playsinline preload="metadata"></video>';
            }
            $html .= '</div>' . "\n";
            $html .= $this->scrim($slide);
            $html .= '<div class="fp-content fp-kind-video fp-align-' . self::e($align)
                . ' fp-anim-' . self::e($anim) . '">' . "\n";
            $html .= '<div class="fp-content-inner">';
            $html .= $this->conditional('<p class="fp-kicker">%s</p>', $slide['kicker'] ?? '');
            $html .= $this->renderHeading($slide, $isFirst);
            $html .= $this->conditional('<p class="fp-desc">%s</p>', $slide['description'] ?? '');
            $html .= '<div class="fp-cta-row">' . $this->renderCtas($slide);
            if ($hasVideo) {
                $html .= '<button type="button" class="fp-video-btn">Pause Video</button>';
            }
            $html .= '</div></div></div>';

            return $html;
        }

        // hero / promo (mặc định)
        $html = $this->renderMedia($slide, $isFirst);
        $html .= $this->scrim($slide);
        $html .= '<div class="fp-content fp-kind-' . self::e($kind) . ' fp-align-' . self::e($align)
            . ' fp-anim-' . self::e($anim) . '">' . "\n";
        $html .= '<div class="fp-content-inner">';
        $html .= $this->conditional('<p class="fp-kicker">%s</p>', $slide['kicker'] ?? '');
        if ($kind === 'promo') {
            $html .= '<span class="fp-promo-rule" aria-hidden="true"></span>';
        }
        $html .= $this->renderHeading($slide, $isFirst);
        $html .= $this->conditional('<p class="fp-secondary-meta">%s</p>', $slide['secondaryMeta'] ?? '');
        $html .= $this->conditional('<p class="fp-desc">%s</p>', $slide['description'] ?? '');
        $html .= $this->renderCtas($slide);
        $html .= '</div></div>';

        return $html;
    }

    /** @param array<string, mixed> $slide */
    private function renderHeading(array $slide, bool $isFirst): string
    {
        $tag = $isFirst ? 'h1' : 'h2';

        return '<' . $tag . ' class="fp-heading">' . self::e((string) ($slide['headline'] ?? '')) . '</' . $tag . '>';
    }

    /** @param array<string, mixed> $slide */
    private function renderMedia(array $slide, bool $isFirst): string
    {
        $src = trim((string) ($slide['imageUrl'] ?? ''));
        $focal = $this->pick($slide['focalPoint'] ?? 'center', self::FOCALS, 'center');

        if ($src === '') {
            $label = trim((string) ($slide['headline'] ?? '')) !== ''
                ? (string) $slide['headline']
                : 'Image preview unavailable';

            return '<div class="fp-media-frame"><div class="fp-media-fallback"><span>'
                . self::e($label) . '</span></div></div>';
        }

        return '<div class="fp-media-frame">'
            . '<img class="fp-media-img" src="' . self::e($src) . '"'
            . ' alt="' . self::e((string) ($slide['alt'] ?? '')) . '"'
            . ' width="1600" height="900"'
            . ' loading="' . ($isFirst ? 'eager' : 'lazy') . '"'
            . ' decoding="' . ($isFirst ? 'sync' : 'async') . '"'
            . ' fetchpriority="' . ($isFirst ? 'high' : 'auto') . '"'
            . ' referrerpolicy="no-referrer"'
            . ' data-fp-fallback="' . self::e((string) ($slide['headline'] ?? '')) . '"'
            . ' style="object-position: ' . self::e($focal) . '">'
            . '</div>';
    }

    /** @param array<string, mixed> $slide */
    private function renderCtas(array $slide): string
    {
        $hasPrimary = trim((string) ($slide['ctaLabel'] ?? '')) !== '';
        $hasSecondary = trim((string) ($slide['secondaryCtaLabel'] ?? '')) !== '';
        if (!$hasPrimary && !$hasSecondary) {
            return '';
        }

        $html = '<div class="fp-cta-row">';
        if ($hasPrimary) {
            $html .= '<a class="fp-cta" href="' . self::e((string) ($slide['ctaHref'] ?? '') ?: '#') . '">'
                . self::e((string) $slide['ctaLabel']) . '</a>';
        }
        if ($hasSecondary) {
            $html .= '<a class="fp-cta-secondary" href="' . self::e((string) ($slide['ctaHref'] ?? '') ?: '#') . '">'
                . self::e((string) $slide['secondaryCtaLabel']) . '</a>';
        }
        $html .= '</div>';

        return $html;
    }

    /** @param array<string, mixed> $slide */
    private function scrim(array $slide): string
    {
        $strength = max(0, min(100, (int) ($slide['scrimStrength'] ?? 65)));

        return '<div class="fp-scrim" style="--fp-scrim: ' . number_format($strength / 100, 2, '.', '') . '"></div>';
    }

    /** @param array<string, mixed> $cfg */
    private function renderArrows(array $cfg, int $cur, int $total): string
    {
        $loop = (bool) $cfg['loop'];
        $prevDisabled = !$loop && $cur === 0;
        $nextDisabled = !$loop && $cur === $total - 1;

        $svgPrev = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="m15 18-6-6 6-6" /></svg>';
        $svgNext = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="m9 18 6-6-6-6" /></svg>';

        $html = '      <button type="button" class="fp-arrow fp-arrow-prev" aria-label="Previous slide"'
            . ($prevDisabled ? ' disabled' : '') . '>' . $svgPrev . '</button>' . "\n";
        $html .= '      <button type="button" class="fp-arrow fp-arrow-next" aria-label="Next slide"'
            . ($nextDisabled ? ' disabled' : '') . '>' . $svgNext . '</button>' . "\n";

        return $html;
    }

    /** @param array<int, array<string, mixed>> $slides */
    private function renderControls(array $slides, int $cur, int $total): string
    {
        $html = '  <div class="fp-controls-bar">' . "\n";
        $html .= '    <div class="fp-dots" role="tablist" aria-label="Slide pagination">' . "\n";
        foreach ($slides as $idx => $slide) {
            $label = 'Go to slide ' . ($idx + 1) . ': '
                . ($this->slideTitle($slide, $idx) !== ''
                    ? $this->slideTitle($slide, $idx)
                    : 'Image slide');
            $html .= '      <button type="button" role="tab" class="fp-dot'
                . ($idx === $cur ? ' is-active' : '') . '"'
                . ' aria-selected="' . ($idx === $cur ? 'true' : 'false') . '"'
                . ' aria-label="' . self::e($label) . '"'
                . ' data-idx="' . $idx . '"></button>' . "\n";
        }
        $html .= '    </div>' . "\n";
        $html .= '    <span class="fp-counter">' . $this->p2($cur + 1) . ' / ' . $this->p2($total) . '</span>' . "\n";
        $html .= '  </div>' . "\n";

        return $html;
    }

    /** @param array<int, array<string, mixed>> $slides */
    private function renderThumbs(array $slides, int $cur): string
    {
        $html = '  <div class="fp-thumbs" role="list" aria-label="Slide thumbnails">' . "\n";
        foreach ($slides as $idx => $slide) {
            $html .= '    <button type="button" class="fp-thumb-btn'
                . ($idx === $cur ? ' is-active' : '') . '" data-idx="' . $idx . '">'
                . '<img class="fp-thumb-img" src="' . self::e((string) ($slide['imageUrl'] ?? '')) . '"'
                . ' alt="" width="112" height="72" loading="lazy" decoding="async" referrerpolicy="no-referrer">'
                . '<span class="fp-thumb-copy">'
                . '<span class="fp-thumb-title">' . self::e($this->slideTitle($slide, $idx)) . '</span>'
                . '<span class="fp-thumb-kind">' . self::e((string) ($slide['kind'] ?? 'hero')) . '</span>'
                . '</span></button>' . "\n";
        }
        $html .= '  </div>' . "\n";

        return $html;
    }

    /**
     * Nút nav dùng chung cho bento rail (có thumb) — tab-bar render riêng.
     *
     * @param array<string, mixed> $slide
     */
    private function renderNavItem(string $class, int $idx, int $cur, string $title, array $slide): string
    {
        return '          <button type="button" class="' . $class
            . ($idx === $cur ? ' is-active' : '') . '" data-idx="' . $idx . '">'
            . '<img class="fp-bento-thumb" src="' . self::e((string) ($slide['imageUrl'] ?? '')) . '"'
            . ' alt="" width="104" height="72" loading="lazy" decoding="async" referrerpolicy="no-referrer">'
            . '<span class="fp-bento-copy">'
            . '<span class="fp-bento-title">' . self::e($title) . '</span>'
            . '<span class="fp-bento-kind">' . self::e((string) ($slide['kind'] ?? 'hero')) . '</span>'
            . '</span></button>' . "\n";
    }

    /** @param array<string, mixed> $slide */
    private function slideTitle(array $slide, int $idx): string
    {
        $headline = trim((string) ($slide['headline'] ?? ''));
        $alt = trim((string) ($slide['alt'] ?? ''));

        return $headline !== '' ? $headline : ($alt !== '' ? $alt : 'Image Slide ' . ($idx + 1));
    }

    private function conditional(string $tpl, mixed $value): string
    {
        $value = (string) $value;
        if (trim($value) === '') {
            return '';
        }

        return sprintf($tpl, self::e($value));
    }

    /** @param array<string, mixed> $config @return array<string, mixed> */
    private function normalizeConfig(array $config): array
    {
        $cfg = array_merge([
            'id' => 'slider',
            'title' => 'Slider',
            'layout' => 'hero',
            'aspectRatio' => '16/9',
            'transition' => 'parallax',
            'durationMs' => 650,
            'autoplay' => true,
            'intervalMs' => 5500,
            'loop' => true,
            'pauseOnHover' => true,
            'showArrows' => true,
            'showDots' => true,
            'showThumbnails' => true,
            'showProgress' => true,
        ], $config);

        $cfg['layout'] = $this->pick($cfg['layout'], self::LAYOUTS, 'hero');
        $cfg['transition'] = $this->pick($cfg['transition'], self::TRANSITIONS, 'parallax');
        $cfg['aspectRatio'] = $this->pick($cfg['aspectRatio'], self::ASPECTS, '16/9');
        $cfg['durationMs'] = max(100, (int) $cfg['durationMs']);
        $cfg['intervalMs'] = max(1500, (int) $cfg['intervalMs']);
        foreach (['autoplay', 'loop', 'pauseOnHover', 'showArrows', 'showDots', 'showThumbnails', 'showProgress'] as $flag) {
            $cfg[$flag] = (bool) $cfg[$flag];
        }

        return $cfg;
    }

    /** Config tối giản JS cần (layout/transition đọc được từ class + CSS var). */
    private function jsConfig(array $cfg): string
    {
        $js = [
            'layout' => $cfg['layout'],
            'transition' => $cfg['transition'],
            'durationMs' => $cfg['durationMs'],
            'intervalMs' => $cfg['intervalMs'],
            'autoplay' => $cfg['autoplay'],
            'loop' => $cfg['loop'],
            'pauseOnHover' => $cfg['pauseOnHover'],
            'showProgress' => $cfg['showProgress'],
        ];

        return json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<int, string> $allowed */
    private function pick(mixed $value, array $allowed, string $default): string
    {
        $value = (string) $value;

        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function p2(int $n): string
    {
        return str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
