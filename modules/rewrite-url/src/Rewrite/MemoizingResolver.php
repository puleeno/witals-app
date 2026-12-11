<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

use Modules\RewriteUrl\Contracts\RewriteResolverInterface;

/**
 * Decorator: memoizes resolution results (hits and misses) per normalized
 * path for the current request/process. Object URL lookups may be asked
 * repeatedly (rewrite dispatch, menus, SEO blocks) — the inner chain and
 * its DB queries run once per path.
 */
final class MemoizingResolver implements RewriteResolverInterface
{
    /** @var array<string, ?RewriteMatch> */
    private array $cache = [];

    public function __construct(
        private readonly RewriteResolverInterface $inner,
    ) {
    }

    public function resolve(string $path): ?RewriteMatch
    {
        $key = ObjectUrlRegistry::normalize($path);
        if (!array_key_exists($key, $this->cache)) {
            $this->cache[$key] = $this->inner->resolve($path);
        }

        return $this->cache[$key];
    }

    public function priority(): int
    {
        return $this->inner->priority();
    }

    public function flush(): void
    {
        $this->cache = [];
    }
}
