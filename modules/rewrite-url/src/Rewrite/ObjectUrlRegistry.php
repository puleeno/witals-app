<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

use Cycle\Database\DatabaseProviderInterface;
use Modules\RewriteUrl\Contracts\RewriteResolverInterface;
use Modules\RewriteUrl\Rewrite\Sources\CategorizedSlugUrlSource;
use Modules\RewriteUrl\Rewrite\Sources\ExplicitUrlSource;
use Modules\RewriteUrl\Rewrite\Sources\StoredPathUrlSource;

/**
 * Tier-2 registry: the object's own URL.
 *
 * Holds one DataTypeDefinition per type and composes the resolution Chain
 * of Responsibility from strategy sources:
 *
 *   ExplicitUrlSource (10) -> StoredPathUrlSource (20) -> CategorizedSlugUrlSource (30)
 *
 * wrapped in a MemoizingResolver decorator. New strategies can be plugged
 * in via addResolver() without touching this registry or its callers.
 */
final class ObjectUrlRegistry
{
    /** @var array<string, DataTypeDefinition> */
    private array $definitions = [];

    private readonly ExplicitUrlSource $explicit;
    private readonly ResolverChain $chain;
    private readonly MemoizingResolver $memoized;

    public function __construct(
        private readonly ?DatabaseProviderInterface $dbal = null,
    ) {
        $this->explicit = new ExplicitUrlSource();
        $this->chain = new ResolverChain();
        $this->chain->add($this->explicit);
        $this->memoized = new MemoizingResolver($this->chain);
    }

    public static function normalize(string $path): string
    {
        $path = rawurldecode($path);
        $path = (string) preg_replace('#/+#', '/', $path);
        $path = '/' . ltrim($path, '/');

        return rtrim($path, '/') ?: '/';
    }

    public function registerDefinition(DataTypeDefinition $definition): void
    {
        $this->definitions[$definition->type] = $definition;

        $source = match ($definition->kind) {
            DataTypeDefinition::KIND_PATH => new StoredPathUrlSource($this->dbal, $definition),
            DataTypeDefinition::KIND_CATEGORIZED => new CategorizedSlugUrlSource($this->dbal, $definition, $this->explicit),
            default => null,
        };

        if ($source !== null) {
            $this->chain->add($source);
        }
    }

    public function definition(string $type): ?DataTypeDefinition
    {
        return $this->definitions[$type] ?? null;
    }

    /** @return array<string, DataTypeDefinition> */
    public function definitions(): array
    {
        return $this->definitions;
    }

    /** Plug a custom resolution strategy into the tier-2 chain. */
    public function addResolver(RewriteResolverInterface $resolver, ?int $priority = null): void
    {
        $this->chain->add($resolver, $priority);
    }

    public function explicitSource(): ExplicitUrlSource
    {
        return $this->explicit;
    }

    /**
     * Register one object's own URL explicitly — any path, any type,
     * with or without a database row behind it.
     *
     * @param mixed $handler action override (default: data type handler)
     * @param array<string, mixed> $meta extra params/row data
     */
    public function registerObject(
        string $type,
        ?int $id,
        string $path,
        mixed $handler = null,
        array $meta = [],
        ?string $alias = null,
        ?string $slug = null,
        ?string $category = null,
    ): void {
        $this->explicit->register($type, $id, $path, $handler, $meta, $alias, $slug, $category);
        $this->memoized->flush();
    }

    public function resolve(string $path): ?RewriteMatch
    {
        $match = $this->memoized->resolve($path);

        return $match !== null ? $this->enrichExplicitMatch($match) : null;
    }

    /**
     * Objects registered under an arbitrary URL often carry no slug/cat —
     * derive them from the stored row so the type handler (which expects
     * those params) can render the object at its custom address.
     */
    private function enrichExplicitMatch(RewriteMatch $match): RewriteMatch
    {
        if ($match->handler !== null || $match->id === null) {
            return $match;
        }

        $definition = $this->definitions[$match->type] ?? null;
        if ($definition === null || !$definition->hasTable()) {
            return $match;
        }

        $needsSlug = $definition->kind === DataTypeDefinition::KIND_CATEGORIZED && $match->slug === null;
        $needsCategory = $definition->kind === DataTypeDefinition::KIND_CATEGORIZED && $match->category === null;
        if (!$needsSlug && !$needsCategory) {
            return $match;
        }

        $row = $this->find($match->type, $match->id);
        if ($row === null) {
            return $match;
        }

        $slug = $match->slug ?? (string) ($row[$definition->urlColumn] ?? '');
        $category = $match->category;
        if ($needsCategory && $definition->categoryTable !== null) {
            $catId = (int) ($row[$definition->categoryFk] ?? 0);
            $explicitPath = $catId > 0 ? $this->explicit->pathFor('category', $catId) : null;
            if ($explicitPath !== null) {
                $category = ltrim($explicitPath, '/');
            } else {
                $catRow = $catId > 0
                    ? $this->findRow($definition->categoryTable, $definition->categoryPk, $catId)
                    : null;
                $catUrl = trim((string) ($catRow[$definition->categoryUrlColumn] ?? ''), '/');
                $category = $catUrl !== '' ? explode('/', $catUrl)[0] : null;
            }
        }

        return new RewriteMatch(
            type: $match->type,
            id: $match->id,
            path: $match->path,
            tier: $match->tier,
            handler: $match->handler,
            slug: $slug !== '' ? $slug : null,
            category: $category,
            alias: $match->alias,
            meta: array_merge($match->meta, ['row' => $match->meta['row'] ?? $row]),
        );
    }

    /**
     * Fetch an object row by type + primary key (for URL generation).
     *
     * @return array<string, mixed>|null
     */
    public function find(string $type, int $id): ?array
    {
        $definition = $this->definition($type);
        if ($definition === null || $definition->table === '') {
            return null;
        }

        return $this->findRow($definition->table, $definition->pk, $id);
    }

    /**
     * Fetch any row by table + pk (e.g. the category row of an object).
     *
     * @return array<string, mixed>|null
     */
    public function findRow(string $table, string $pk, int $id): ?array
    {
        if ($this->dbal === null || $table === '') {
            return null;
        }

        try {
            $rows = $this->dbal->database()->select()->from($table)
                ->where($pk, $id)->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }
}
