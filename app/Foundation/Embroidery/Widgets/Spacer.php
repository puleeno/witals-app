<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Spacer extends WidgetBase
{
    protected function renderWidget(): string
    {
        return '<div style="height:' . (int) ($this->settings['space'] ?? 40) . 'px;"></div>';
    }
}
