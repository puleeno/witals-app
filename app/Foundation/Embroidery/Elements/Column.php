<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Elements;

use App\Foundation\Embroidery\Contracts\ElementInterface;
use App\Foundation\Embroidery\Support\Escaper;

class Column extends ElementBase
{
    protected ?int $width = null;

    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->elType = 'column';
        if (isset($data['width'])) {
            $this->width = (int) $data['width'];
        }
    }

    public function getWidth(): int
    {
        return $this->width ?? (int) ($this->settings['width'] ?? 100) ?: 100;
    }

    protected function renderContent(): string
    {
        $s = $this->settings;
        $width = $this->getWidth();
        if ($width <= 0) {
            $width = 100;
        }
        // Column width can be top-level in JSON
        // handled by ElementFactory passing width into settings? We'll read from raw via property? Store width in settings fallback.
        $pad = (int) ($s['padding'] ?? 10);
        $vis = Escaper::visibilityClasses($s);

        $widgetsHtml = '';
        foreach ($this->elements as $w) {
            if ($w instanceof ElementInterface) {
                if (!empty($w->getSettings()['hidden'])) {
                    continue;
                }
                $wVis = Escaper::visibilityClasses($w->getSettings());
                $widgetsHtml .= '<div class="emb-widget-wrap ' . $wVis . '" data-emb-id="' . Escaper::esc($w->getId()) . '">' . $w->render() . '</div>' . "\n";
            }
        }

        return '<div class="embroidery-column ' . $vis . '" style="flex:0 0 ' . $width . '%;max-width:' . $width . '%;padding:' . $pad . 'px;box-sizing:border-box;">' . $widgetsHtml . '</div>';
    }
}
