<?php

declare(strict_types=1);

namespace App\Foundation\Context;

/**
 * Resolved render context for one URL.
 *
 * Layers are ordered from the outermost (root/home/ancestor) to the
 * innermost (the object that is actually rendered). This mirrors the
 * WordPress hierarchical page model: home -> ancestor -> category -> object.
 */
final class RenderContext
{
    /** @param array<int, RenderContextLayer> $layers */
    public function __construct(
        public readonly string $path,
        public readonly array $layers = [],
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->layers === [];
    }

    /** @return array<int, RenderContextLayer> */
    public function layers(): array
    {
        return $this->layers;
    }

    public function innermost(): ?RenderContextLayer
    {
        return $this->layers === [] ? null : $this->layers[array_key_last($this->layers)];
    }

    public function find(string $kind): ?RenderContextLayer
    {
        foreach ($this->layers as $layer) {
            if ($layer->kind === $kind) {
                return $layer;
            }
        }

        return null;
    }

    /**
     * Edit choices for the admin bar: one entry for the concrete object and
     * one for its object type.
     *
     * @return array<int, array{label: string, url: string, group: string}>
     */
    public function editTargets(): array
    {
        $targets = [];
        $seen = [];

        foreach ($this->layers as $layer) {
            if ($layer->editUrl !== '' && !isset($seen[$layer->editUrl])) {
                $seen[$layer->editUrl] = true;
                $targets[] = [
                    'label' => 'Sửa ' . $layer->label,
                    'url'   => $layer->editUrl,
                    'group' => 'object',
                ];
            }
            if ($layer->typeEditUrl !== '' && !isset($seen[$layer->typeEditUrl])) {
                $seen[$layer->typeEditUrl] = true;
                $targets[] = [
                    'label' => 'Sửa loại ' . $layer->typeLabel,
                    'url'   => $layer->typeEditUrl,
                    'group' => 'type',
                ];
            }
        }

        return $targets;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'path'   => $this->path,
            'layers' => array_map(static fn (RenderContextLayer $l) => $l->toArray(), $this->layers),
        ];
    }
}