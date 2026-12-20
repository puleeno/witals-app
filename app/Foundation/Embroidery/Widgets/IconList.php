<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class IconList extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $items = is_array($s['items'] ?? null) ? $s['items'] : [];
        $li = '';
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $li .= '<li style="display:flex;align-items:center;gap:10px;margin-bottom:' . (int) ($s['space_between'] ?? 8) . 'px;color:' . Escaper::esc((string) ($s['text_color'] ?? '#55595c')) . ';font-size:15px;">'
                . '<i class="' . Escaper::esc((string) ($it['icon'] ?? 'fa fa-check')) . '" style="color:' . Escaper::esc((string) ($s['icon_color'] ?? '#39b54a')) . ';"></i>'
                . '<span>' . Escaper::esc((string) ($it['text'] ?? '')) . '</span></li>';
        }

        return '<ul style="list-style:none;padding:0;margin:0;">' . $li . '</ul>';
    }
}
