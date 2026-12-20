<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Html extends WidgetBase
{
    protected function renderWidget(): string
    {
        $html = (string) ($this->settings['html'] ?? '');

        return '<iframe sandbox="" title="Custom HTML" style="width:100%;min-height:80px;border:0;" srcdoc="' . Escaper::esc($html) . '"></iframe>';
    }
}
