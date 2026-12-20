<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Elements;

use App\Foundation\Embroidery\Contracts\ElementInterface;
use App\Foundation\Embroidery\Support\Escaper;

class Section extends ElementBase
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->elType = 'section';
    }

    protected function renderContent(): string
    {
        $s = $this->settings;
        $vis = Escaper::visibilityClasses($s);
        $bg = !empty($s['background_gradient'])
            ? 'background:linear-gradient(135deg, ' . Escaper::esc((string) ($s['background_color'] ?? '#495157')) . ', ' . Escaper::esc((string) $s['background_gradient']) . ');'
            : 'background:' . Escaper::esc((string) ($s['background_color'] ?? 'transparent')) . ';';
        $pad = 'padding:' . (int) ($s['padding_top'] ?? 32) . 'px ' . (int) ($s['padding_right'] ?? 24) . 'px ' . (int) ($s['padding_bottom'] ?? 32) . 'px ' . (int) ($s['padding_left'] ?? 24) . 'px;';
        $maxW = (($s['content_width'] ?? '') === 'full') ? '100%' : '1140px';

        $colsHtml = '';
        foreach ($this->elements as $col) {
            if ($col instanceof ElementInterface) {
                if (!empty($col->getSettings()['hidden'])) {
                    continue;
                }
                $colsHtml .= $col->render() . "\n";
            }
        }

        $id = Escaper::esc($this->id);

        return '<section class="embroidery-section ' . $vis . '" data-emb-id="' . $id . '" style="position:relative;' . $bg . $pad . '"><div class="embroidery-container" style="max-width:' . $maxW . ';margin:0 auto;display:flex;flex-wrap:wrap;">' . $colsHtml . '</div></section>';
    }
}
