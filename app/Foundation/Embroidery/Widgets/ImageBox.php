<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class ImageBox extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';">'
            . '<img src="' . Escaper::esc(Escaper::safeUrl($s['image'] ?? '')) . '" alt="' . Escaper::esc((string) ($s['title_text'] ?? '')) . '" style="max-width:100%;border-radius:3px;margin-bottom:12px;" loading="lazy">'
            . '<h3 style="color:' . Escaper::esc((string) ($s['title_color'] ?? '#495157')) . ';font-size:19px;margin:0 0 8px;">' . Escaper::esc((string) ($s['title_text'] ?? '')) . '</h3>'
            . '<p style="color:' . Escaper::esc((string) ($s['text_color'] ?? '#6d7882')) . ';font-size:14px;line-height:1.6;margin:0;">' . Escaper::esc((string) ($s['description_text'] ?? '')) . '</p></div>';
    }
}
