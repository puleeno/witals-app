<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Icon extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';font-size:' . (int) ($s['size'] ?? 48) . 'px;color:' . Escaper::esc((string) ($s['primary_color'] ?? '#B7084E')) . ';margin-bottom:12px;">'
            . '<i class="' . Escaper::esc((string) ($s['icon'] ?? 'fa fa-star')) . '"></i></div>';
    }
}
