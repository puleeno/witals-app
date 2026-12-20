<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Shortcode extends WidgetBase
{
    protected function renderWidget(): string
    {
        return '<div style="padding:10px 14px;background:#f7f7f7;border:1px solid #d5dadf;font-family:monospace;font-size:13px;color:#495157;">' . Escaper::esc((string) ($this->settings['shortcode'] ?? '')) . '</div>';
    }
}
