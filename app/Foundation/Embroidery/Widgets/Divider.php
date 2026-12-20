<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Divider extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div style="padding:' . (int) ($s['gap'] ?? 15) . 'px 0;text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';">'
            . '<span style="display:inline-block;width:' . (int) ($s['width'] ?? 100) . '%;border-top:' . (int) ($s['weight'] ?? 1) . 'px ' . Escaper::esc((string) ($s['style'] ?? 'solid')) . ' ' . Escaper::esc((string) ($s['color'] ?? '#d5dadf')) . ';"></span></div>';
    }
}
