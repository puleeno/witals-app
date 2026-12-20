<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Counter extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div style="text-align:center;padding:12px;">'
            . '<div style="font-size:48px;font-weight:700;color:' . Escaper::esc((string) ($s['number_color'] ?? '#B7084E')) . ';line-height:1.1;">'
            . Escaper::esc((string) ($s['prefix'] ?? '')) . (int) ($s['ending_number'] ?? 0) . Escaper::esc((string) ($s['suffix'] ?? '')) . '</div>'
            . '<div style="font-size:15px;color:' . Escaper::esc((string) ($s['title_color'] ?? '#55595c')) . ';margin-top:6px;">' . Escaper::esc((string) ($s['title'] ?? '')) . '</div></div>';
    }
}
