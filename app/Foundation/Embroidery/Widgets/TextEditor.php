<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class TextEditor extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $style = 'text-align:' . Escaper::esc((string) ($s['align'] ?? 'left'))
            . ';color:' . Escaper::esc((string) ($s['text_color'] ?? '#6d7882'))
            . ';font-size:' . (int) ($s['font_size'] ?? 15) . 'px'
            . ';line-height:' . (float) ($s['line_height'] ?? 1.65)
            . ';margin-bottom:12px;';

        return '<div class="embroidery-text-editor emb-richtext" style="' . $style . '">' . Escaper::sanitizeRichHtml($s['text'] ?? '') . '</div>';
    }
}
