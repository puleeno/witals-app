<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Tabs extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $tabs = is_array($s['tabs'] ?? null) ? $s['tabs'] : [];
        $out = '<div class="emb-tabs">';
        foreach ($tabs as $i => $t) {
            if (!is_array($t)) {
                continue;
            }
            $out .= '<div class="emb-tab' . ($i === 0 ? ' is-active' : '') . '">'
                . '<div class="emb-tab-title">' . Escaper::esc((string) ($t['tab_title'] ?? '')) . '</div>'
                . '<div class="emb-tab-content">' . Escaper::sanitizeRichHtml($t['tab_content'] ?? '') . '</div></div>';
        }

        return $out . '</div>';
    }
}
