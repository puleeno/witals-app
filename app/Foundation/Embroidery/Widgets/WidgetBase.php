<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Widgets;

use App\Foundation\Embroidery\Elements\ElementBase;
use App\Foundation\Embroidery\Support\Escaper;

abstract class WidgetBase extends ElementBase
{
    protected string $widgetType;

    /** @param array<string, mixed> $data */
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->elType = 'widget';
        $this->widgetType = (string) ($data['widgetType'] ?? ($data['widget_type'] ?? ''));
    }

    public function getWidgetType(): string
    {
        return $this->widgetType;
    }

    abstract protected function renderWidget(): string;

    protected function renderContent(): string
    {
        return $this->renderWidget();
    }

    protected function esc(mixed $v): string
    {
        return Escaper::esc((string) ($v ?? ''));
    }

    protected function safeUrl(mixed $v): string
    {
        return Escaper::safeUrl($v);
    }
}
