<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Contracts;

interface ElementInterface extends RenderableInterface
{
    public function getId(): string;

    public function getType(): string; // elType: section|column|widget

    public function getWidgetType(): string; // widget type when type === widget

    /** @return array<string, mixed> */
    public function getSettings(): array;

    public function getSetting(string $key, mixed $default = null): mixed;

    /** @return array<int, ElementInterface> */
    public function getChildren(): array;

    public function addChild(ElementInterface $child): void;
}
