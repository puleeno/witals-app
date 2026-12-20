<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class IconBox extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div class="embroidery-icon-box-wrapper" style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';padding:10px;">'
            . '<div style="font-size:36px;color:' . Escaper::esc((string) ($s['primary_color'] ?? '#B7084E')) . ';margin-bottom:12px;"><i class="' . Escaper::esc((string) ($s['icon'] ?? 'fa fa-bolt')) . '"></i></div>'
            . '<h3 style="color:' . Escaper::esc((string) ($s['title_color'] ?? '#495157')) . ';font-size:19px;margin:0 0 8px;">' . Escaper::esc((string) ($s['title_text'] ?? '')) . '</h3>'
            . '<p style="color:' . Escaper::esc((string) ($s['text_color'] ?? '#6d7882')) . ';font-size:14px;line-height:1.6;margin:0;">' . Escaper::esc((string) ($s['description_text'] ?? '')) . '</p></div>';
    }
}
