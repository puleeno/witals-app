<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Accordion extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $items = is_array($s['items'] ?? null) ? $s['items'] : [];
        $out = '<div class="emb-accordion">';
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $out .= '<details class="emb-acc-item"><summary>' . Escaper::esc((string) ($it['title'] ?? '')) . '</summary>'
                . '<div class="emb-acc-content">' . Escaper::sanitizeRichHtml($it['content'] ?? '') . '</div></details>';
        }

        return $out . '</div>';
    }
}
