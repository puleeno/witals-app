<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Heading extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $tag = in_array($s['header_size'] ?? 'h2', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'], true) ? (string) $s['header_size'] : 'h2';
        $style = 'text-align:' . Escaper::esc((string) ($s['align'] ?? 'left'))
            . ';color:' . Escaper::esc((string) ($s['title_color'] ?? '#495157'))
            . ';font-size:' . (int) ($s['font_size'] ?? 28) . 'px'
            . ';font-weight:' . Escaper::esc((string) ($s['font_weight'] ?? '600'))
            . ';font-family:\'' . Escaper::esc((string) ($s['font_family'] ?? 'Roboto')) . '\',sans-serif'
            . ';margin:0 0 12px;line-height:1.25;';
        $inner = !empty($s['link'])
            ? '<a href="' . Escaper::esc(Escaper::safeUrl($s['link'])) . '" style="color:inherit;text-decoration:none;">' . Escaper::esc((string) ($s['title'] ?? '')) . '</a>'
            : Escaper::esc((string) ($s['title'] ?? ''));

        return '<' . $tag . ' class="embroidery-heading-title" style="' . $style . '">' . $inner . '</' . $tag . '>';
    }
}
