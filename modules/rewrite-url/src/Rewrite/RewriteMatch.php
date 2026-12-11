<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

/**
 * Result of a successful rewrite resolution: one concrete object (tier 2)
 * ready to be rendered by its data type handler.
 */
final class RewriteMatch
{
    /**
     * @param mixed $handler controller action ([Class, 'method']), Closure, or null (= data type handler)
     * @param array<string, mixed> $meta object row + resolved params
     */
    public function __construct(
        public readonly string $type,
        public readonly ?int $id,
        public readonly string $path,
        public readonly string $tier = 'object',
        public readonly mixed $handler = null,
        public readonly ?string $slug = null,
        public readonly ?string $category = null,
        public readonly ?string $alias = null,
        public readonly array $meta = [],
    ) {
    }

    /**
     * Parameters handed to the handler action. Keys mirror the handler
     * signatures of the consuming controllers (alias / cat / slug / id).
     *
     * @return array<string, mixed>
     */
    public function params(): array
    {
        $params = array_filter([
            'type' => $this->type,
            'id' => $this->id,
            'slug' => $this->slug,
            'cat' => $this->category,
            'category' => $this->category,
            'alias' => $this->alias,
            'path' => $this->path,
        ], static fn ($v) => $v !== null && $v !== '');

        // NewsController::show() takes {id}; feed it the slug as well.
        if ($this->type === 'news' && $this->slug !== null && $this->slug !== '') {
            $params['id'] = $this->slug;
        }

        return array_merge($params, $this->meta['params'] ?? []);
    }
}
