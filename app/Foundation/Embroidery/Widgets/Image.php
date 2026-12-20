<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Image extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $caption = !empty($s['caption']) ? '<figcaption style="font-size:13px;color:#818a91;margin-top:6px;">' . Escaper::esc((string) $s['caption']) . '</figcaption>' : '';

        return '<figure style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';margin:0 0 12px;">'
            . '<img src="' . Escaper::esc(Escaper::safeUrl($s['url'] ?? '')) . '" alt="' . Escaper::esc((string) ($s['alt'] ?? '')) . '" style="max-width:100%;width:' . (int) ($s['width'] ?? 100) . '%;border-radius:' . (int) ($s['border_radius'] ?? 0) . 'px;" loading="lazy">'
            . $caption . '</figure>';
    }
}
