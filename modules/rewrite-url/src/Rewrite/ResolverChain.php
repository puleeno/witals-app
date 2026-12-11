<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

use Modules\RewriteUrl\Contracts\RewriteResolverInterface;

/**
 * Chain of Responsibility over tier-2 resolvers.
 *
 * Strategies are tried in ascending priority; the first match wins and
 * null bubbles to the next strategy. The chain itself implements
 * RewriteResolverInterface, so chains can be nested and decorated
 * (e.g. MemoizingResolver) transparently.
 */
final class ResolverChain implements RewriteResolverInterface
{
    /** @var array<int, array<int, RewriteResolverInterface>> priority => strategies */
    private array $byPriority = [];

    public function add(RewriteResolverInterface $resolver, ?int $priority = null): void
    {
        $this->byPriority[$priority ?? $resolver->priority()][] = $resolver;
    }

    public function resolve(string $path): ?RewriteMatch
    {
        $priorities = array_keys($this->byPriority);
        sort($priorities);

        foreach ($priorities as $priority) {
            foreach ($this->byPriority[$priority] as $resolver) {
                $match = $resolver->resolve($path);
                if ($match !== null) {
                    return $match;
                }
            }
        }

        return null;
    }

    public function priority(): int
    {
        return 0;
    }

    /** @return array<int, RewriteResolverInterface> strategies in try-order */
    public function resolvers(): array
    {
        $priorities = array_keys($this->byPriority);
        sort($priorities);

        $all = [];
        foreach ($priorities as $priority) {
            array_push($all, ...$this->byPriority[$priority]);
        }

        return $all;
    }
}
