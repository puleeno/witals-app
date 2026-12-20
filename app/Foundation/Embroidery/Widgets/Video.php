<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Video extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $url = Escaper::safeUrl($s['url'] ?? '');
        $ar = (string) ($s['aspect_ratio'] ?? '16/9');

        return '<div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;">'
            . '<iframe src="' . Escaper::esc($url) . '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen loading="lazy"></iframe></div>'
            . (!empty($s['caption']) ? '<div style="font-size:13px;color:#818a91;margin-top:6px;text-align:center;">' . Escaper::esc((string) $s['caption']) . '</div>' : '');
    }
}
