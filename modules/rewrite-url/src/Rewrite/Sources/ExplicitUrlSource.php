<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Sources;

use Modules\RewriteUrl\Contracts\RewriteResolverInterface;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;
use Modules\RewriteUrl\Rewrite\RewriteMatch;

/**
 * Explicit strategy: objects registered in code with an arbitrary own URL,
 * regardless of any table. This is the "attach any URL to anything" entry
 * point — e.g. Rewrite::object('product', 299, '/khuyen-mai/cay-dua').
 * Highest priority inside tier 2: code registrations beat stored URLs.
 */
final class ExplicitUrlSource implements RewriteResolverInterface
{
    /** @var array<string, RewriteMatch> normalized path => match */
    private array $map = [];

    public function priority(): int
    {
        return 10;
    }

    /**
     * @param mixed $handler action override (default: data type handler)
     * @param array<string, mixed> $meta extra params/row data
     */
    public function register(
        string $type,
        ?int $id,
        string $path,
        mixed $handler = null,
        array $meta = [],
        ?string $alias = null,
        ?string $slug = null,
        ?string $category = null,
    ): void {
        $normalized = ObjectUrlRegistry::normalize($path);
        $this->map[$normalized] = new RewriteMatch(
            type: $type,
            id: $id,
            path: $normalized,
            tier: 'object',
            handler: $handler,
            slug: $slug,
            category: $category,
            alias: $alias ?? ltrim($normalized, '/'),
            meta: $meta,
        );
    }

    public function resolve(string $path): ?RewriteMatch
    {
        return $this->map[ObjectUrlRegistry::normalize($path)] ?? null;
    }

    /** Category id registered under this alias segment, if any. */
    public function idForAlias(string $alias): ?int
    {
        foreach ($this->map as $match) {
            if ($match->alias === $alias && $match->id !== null) {
                return $match->id;
            }
        }

        return null;
    }

    /** First registered path of an object (type + id), if any. */
    public function pathFor(string $type, int $id): ?string
    {
        foreach ($this->map as $match) {
            if ($match->type === $type && $match->id === $id) {
                return $match->path;
            }
        }

        return null;
    }
}
