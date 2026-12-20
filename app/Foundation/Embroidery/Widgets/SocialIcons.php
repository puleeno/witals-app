<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class SocialIcons extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $items = is_array($s['items'] ?? null) ? $s['items'] : [];
        $shape = (string) ($s['shape'] ?? 'rounded');
        $radius = $shape === 'circle' ? '50%' : ($shape === 'square' ? '0' : '4px');
        $out = '';
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $out .= '<a href="' . Escaper::esc(Escaper::safeUrl($it['url'] ?? '')) . '" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0 4px;background:' . Escaper::esc((string) ($it['color'] ?? '#555')) . ';color:#fff;border-radius:' . $radius . ';text-decoration:none;">'
                . '<i class="' . Escaper::esc((string) ($it['icon'] ?? 'fa fa-link')) . '"></i></a>';
        }

        return '<div style="text-align:' . Escaper::esc((string) ($s['align'] ?? 'center')) . ';">' . $out . '</div>';
    }
}
