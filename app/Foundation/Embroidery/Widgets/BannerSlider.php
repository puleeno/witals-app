<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class BannerSlider extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $slides = is_array($s['slides'] ?? null) ? $s['slides'] : [];
        if ($slides === []) {
            return '';
        }
        $out = '<div class="ebs-banner-slider" data-ebs-total="' . count($slides) . '">';
        foreach ($slides as $i => $sl) {
            if (!is_array($sl)) {
                continue;
            }
            $bg = '';
            if (!empty($sl['bg_image'])) {
                $u = Escaper::safeUrl($sl['bg_image']);
                if ($u !== '#') {
                    $bg = 'background-image:url(\'' . Escaper::esc($u) . '\');background-color:' . Escaper::esc((string) ($sl['bg_color'] ?? '#1c1d21')) . ';';
                }
            } else {
                $bg = 'background-color:' . Escaper::esc((string) ($sl['bg_color'] ?? '#1c1d21')) . ';';
            }
            $active = $i === 0 ? ' is-active' : '';
            $out .= '<article class="ebs-slide' . $active . '" data-ebs-slide="' . $i . '" style="--slide-accent:' . Escaper::esc((string) ($sl['accent_color'] ?? '#B7084E')) . ';color:' . Escaper::esc((string) ($sl['text_color'] ?? '#ffffff')) . ';">'
                . '<div class="ebs-slide-bg" style="' . $bg . '"></div>'
                . '<div class="ebs-slide-inner"><div class="ebs-content">'
                . (!empty($sl['badge']) ? '<span class="ebs-badge">' . Escaper::esc((string) $sl['badge']) . '</span>' : '')
                . (!empty($sl['title']) ? '<h2 class="ebs-title">' . Escaper::esc((string) $sl['title']) . '</h2>' : '')
                . (!empty($sl['subtitle']) ? '<p class="ebs-subtitle">' . Escaper::esc((string) $sl['subtitle']) . '</p>' : '')
                . ((!empty($sl['cta_text']) || !empty($sl['secondary_text'])) ? '<div class="ebs-actions">'
                    . (!empty($sl['cta_text']) ? '<a class="ebs-btn ebs-btn-primary" href="' . Escaper::esc(Escaper::safeUrl($sl['cta_link'] ?? '')) . '">' . Escaper::esc((string) $sl['cta_text']) . '</a>' : '')
                    . (!empty($sl['secondary_text']) ? '<a class="ebs-btn ebs-btn-secondary" href="' . Escaper::esc(Escaper::safeUrl($sl['secondary_link'] ?? '')) . '">' . Escaper::esc((string) $sl['secondary_text']) . '</a>' : '')
                    . '</div>' : '')
                . '</div></div></article>';
        }

        return $out . '</div>';
    }
}
