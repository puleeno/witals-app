<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class ImageGallery extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $images = is_array($s['images'] ?? null) ? $s['images'] : [];
        $out = '<div style="display:flex;flex-wrap:wrap;gap:8px;">';
        foreach ($images as $img) {
            if (!is_array($img)) {
                continue;
            }
            $out .= '<img src="' . Escaper::esc(Escaper::safeUrl($img['url'] ?? '')) . '" alt="' . Escaper::esc((string) ($img['alt'] ?? '')) . '" style="max-width:100%;width:' . (int) ($s['width'] ?? 33) . '%;" loading="lazy">';
        }

        return $out . '</div>';
    }
}
