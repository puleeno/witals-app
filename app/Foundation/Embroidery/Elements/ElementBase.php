<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Elements;

use App\Foundation\Embroidery\Contracts\ElementInterface;
use App\Foundation\Embroidery\Support\Escaper;

abstract class ElementBase implements ElementInterface, \App\Foundation\Embroidery\Contracts\JsInjectable
{
    protected string $id;
    protected string $elType;
    /** @var array<string, mixed> */
    protected array $settings = [];
    /** @var array<int, ElementInterface> */
    protected array $elements = [];

    /** @param array<string, mixed> $data */
    public function __construct(array $data = [])
    {
        $this->id = (string) ($data['id'] ?? '');
        $this->elType = (string) ($data['elType'] ?? 'widget');
        $this->settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];
        foreach ($data['elements'] ?? [] as $child) {
            if (is_array($child)) {
                $this->elements[] = $this->createChild($child);
            }
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->elType;
    }

    public function getWidgetType(): string
    {
        return '';
    }

    /** @return array<string, mixed> */
    public function getSettings(): array
    {
        return $this->settings;
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->settings) ? $this->settings[$key] : $default;
    }

    /** @return array<int, ElementInterface> */
    public function getChildren(): array
    {
        return $this->elements;
    }

    public function addChild(ElementInterface $child): void
    {
        $this->elements[] = $child;
    }

    /** Template method hooks */
    protected function beforeRender(): void
    {
    }

    protected function afterRender(): void
    {
    }

    abstract protected function renderContent(): string;

    public function render(): string
    {
        $this->beforeRender();
        $html = $this->renderContent();
        $this->afterRender();

        return $html;
    }

    /** Helper to instantiate children (overridden by factory externally). */
    protected function createChild(array $data): ElementInterface
    {
        return \App\Foundation\Embroidery\Factory\ElementFactory::create($data);
    }

    /** @return array<string, mixed> */
    public function getJsData(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function getJsConstants(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function getJsVariables(): array
    {
        return [];
    }

    protected function esc(mixed $v): string
    {
        return Escaper::esc((string) ($v ?? ''));
    }
}
