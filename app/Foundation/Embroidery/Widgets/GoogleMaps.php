<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class GoogleMaps extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $address = urlencode((string) ($s['address'] ?? ''));
        $zoom = (int) ($s['zoom'] ?? 12);
        $height = (int) ($s['height'] ?? 260);

        return '<iframe src="https://maps.google.com/maps?q=' . $address . '&z=' . $zoom . '&output=embed" style="width:100%;height:' . $height . 'px;border:0;" loading="lazy"></iframe>';
    }
}
