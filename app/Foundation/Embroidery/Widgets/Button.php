<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Button extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $size = Escaper::esc((string) ($s['size'] ?? 'md'));
        $style = 'display:inline-block;background:' . Escaper::esc((string) ($s['background_color'] ?? '#39b54a'))
            . ';color:' . Escaper::esc((string) ($s['text_color'] ?? '#ffffff'))
            . ';border-radius:' . (int) ($s['border_radius'] ?? 3) . 'px'
            . ';padding:12px 24px;text-decoration:none;font-weight:500;';

        return '<div style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'left')) . ';margin-bottom:12px;">'
            . '<a href="' . Escaper::esc(Escaper::safeUrl($s['link'] ?? '')) . '" class="embroidery-button embroidery-size-' . $size . '" style="' . $style . '">' . Escaper::esc((string) ($s['text'] ?? 'Button')) . '</a></div>';
    }
}
