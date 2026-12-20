<?php

declare(strict_types=1);

namespace App\Foundation\Context;

/**
 * One layer of the render context chain for a URL.
 *
 * A layer can point to a concrete object (content, product, category) and,
 * optionally, to the object type that owns it (news, page, product...).
 */
final class RenderContextLayer
{
    public function __construct(
        public readonly string $kind,
        public readonly ?int $id,
        public readonly string $label,
        public readonly string $editUrl = '',
        public readonly string $typeLabel = '',
        public readonly string $typeEditUrl = '',
        public readonly array $meta = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'kind'          => $this->kind,
            'id'            => $this->id,
            'label'         => $this->label,
            'edit_url'      => $this->editUrl,
            'type_label'    => $this->typeLabel,
            'type_edit_url' => $this->typeEditUrl,
            'meta'          => $this->meta,
        ];
    }
}