<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Testimonial extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;

        return '<blockquote style="margin:0;padding:18px;text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';">'
            . '<p style="font-style:italic;font-size:16px;color:#55595c;line-height:1.6;margin:0 0 14px;">"' . Escaper::esc((string) ($s['content'] ?? '')) . '"</p>'
            . '<footer><strong>' . Escaper::esc((string) ($s['name'] ?? '')) . '</strong><div style="font-size:13px;color:#818a91;">' . Escaper::esc((string) ($s['job'] ?? '')) . '</div></footer></blockquote>';
    }
}
