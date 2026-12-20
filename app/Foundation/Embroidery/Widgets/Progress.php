<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Progress extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $percent = max(0, min(100, (int) ($s['percent'] ?? 0)));

        return '<div style="margin-bottom:16px;">'
            . '<div style="font-size:14px;font-weight:500;color:#495157;margin-bottom:6px;">' . Escaper::esc((string) ($s['title'] ?? '')) . '</div>'
            . '<div style="background:' . Escaper::esc((string) ($s['bar_bg_color'] ?? '#eceeef')) . ';height:30px;border-radius:3px;overflow:hidden;">'
            . '<div style="width:' . $percent . '%;background:' . Escaper::esc((string) ($s['bar_color'] ?? '#39b54a')) . ';color:#fff;height:100%;display:flex;justify-content:space-between;align-items:center;padding:0 12px;font-size:12px;">'
            . '<span>' . Escaper::esc((string) ($s['inner_text'] ?? '')) . '</span><span>' . $percent . '%</span></div></div></div>';
    }
}
