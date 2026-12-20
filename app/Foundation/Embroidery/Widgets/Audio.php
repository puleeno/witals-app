<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Audio extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<div style="padding:14px;border:1px solid #d5dadf;border-radius:3px;">'
            . '<div style="font-weight:600;margin-bottom:6px;">' . Escaper::esc((string) ($s['title'] ?? '')) . '</div>'
            . '<iframe src="' . Escaper::esc(Escaper::safeUrl($s['url'] ?? '')) . '" style="width:100%;height:166px;border:0;" loading="lazy"></iframe></div>';
    }
}
