<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Registry;

use App\Foundation\Embroidery\Factory\ElementFactory;

final class WidgetRegistry
{
    /** @var array<string, string> */
    private array $widgets = [];

    public function register(string $type, string $class): void
    {
        $this->widgets[$type] = $class;
        ElementFactory::registerWidget($type, $class);
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->widgets;
    }
}
