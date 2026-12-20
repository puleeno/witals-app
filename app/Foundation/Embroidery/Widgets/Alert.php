<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Support\Escaper;

class Alert extends WidgetBase
{
    protected function renderWidget(): string
    {
        $s = $this->settings;
        $palette = [
            'info' => ['bg' => '#d9edf7', 'border' => '#bce8f1', 'text' => '#31708f'],
            'success' => ['bg' => '#dff0d8', 'border' => '#d6e9c6', 'text' => '#3c763d'],
            'warning' => ['bg' => '#fcf8e3', 'border' => '#faebcc', 'text' => '#8a6d3b'],
            'danger' => ['bg' => '#f2dede', 'border' => '#ebccd1', 'text' => '#a94442'],
        ];
        $p = $palette[$s['alert_type'] ?? 'info'] ?? $palette['info'];

        return '<div style="padding:15px 18px;background:' . $p['bg'] . ';border-left:5px solid ' . $p['border'] . ';color:' . $p['text'] . ';border-radius:2px;">'
            . '<div style="font-weight:700;margin-bottom:4px;">' . Escaper::esc((string) ($s['alert_title'] ?? '')) . '</div>'
            . '<div style="font-size:14px;">' . Escaper::esc((string) ($s['alert_description'] ?? '')) . '</div></div>';
    }
}
