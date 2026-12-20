<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class MenuAnchor extends WidgetBase
{
    protected function renderWidget(): string
    {
        return '<div id="' . Escaper::esc((string) ($this->settings['anchor'] ?? '')) . '"></div>';
    }
}
