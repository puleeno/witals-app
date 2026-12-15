<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Sources;

use Cycle\Database\DatabaseProviderInterface;
use Modules\RewriteUrl\Contracts\RewriteResolverInterface;
use Modules\RewriteUrl\Rewrite\DataTypeDefinition;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;
use Modules\RewriteUrl\Rewrite\RewriteMatch;

/**
 * Template Method for DB-backed object sources:
 *
 *   resolve()  — final skeleton: candidates -> first matching row -> match
 *   candidates($path)   — hook: rows whose stored url may own the path
 *   matchParams($row, $path) — hook: params when the row owns the path, null otherwise
 *
 * Concrete sources (StoredPathUrlSource, CategorizedSlugUrlSource) only
 * implement the hooks; fetching, active filtering and match building are
 * fixed here so every table driver behaves identically.
 */
abstract class AbstractTableUrlSource implements RewriteResolverInterface
{
    public function __construct(
        protected readonly ?DatabaseProviderInterface $dbal,
        protected readonly DataTypeDefinition $definition,
    ) {
    }

    final public function resolve(string $path): ?RewriteMatch
    {
        $path = ObjectUrlRegistry::normalize($path);

        foreach ($this->candidates($path) as $row) {
            $params = $this->matchParams($row, $path);
            if ($params !== null) {
                return $this->buildMatch($row, $path, $params);
            }
        }

        return null;
    }

    /**
     * Rows whose stored url could own $path.
     *
     * @return array<int, array<string, mixed>>
     */
    abstract protected function candidates(string $path): array;

    /**
     * Handler params when $row owns $path, null when it does not.
     *
     * @param array<string, mixed> $row
     * @return array{slug: ?string, category: ?string, alias: ?string, category_row: mixed}|null
     */
    abstract protected function matchParams(array $row, string $path): ?array;

    /**
     * @param array<string, mixed> $row
     * @param array{slug: ?string, category: ?string, alias: ?string, category_row: mixed} $params
     */
    protected function buildMatch(array $row, string $path, array $params): RewriteMatch
    {
        $def = $this->definition;

        return new RewriteMatch(
            type: $def->type,
            id: isset($row[$def->pk]) ? (int) $row[$def->pk] : null,
            path: $path,
            tier: 'object',
            slug: $params['slug'] ?? null,
            category: $params['category'] ?? null,
            alias: $params['alias'] ?? null,
            meta: ['row' => $row, 'category_row' => $params['category_row'] ?? null],
        );
    }

    /**
     * @param array<int, string> $values
     * @return array<int, array<string, mixed>>
     */
    protected function fetchWhereIn(string $table, string $column, array $values, bool $activeOnly = true): array
    {
        if ($this->dbal === null || $values === [] || $table === '') {
            return [];
        }

        try {
            $query = $this->dbal->database()->select()->from($table)
                ->where($column, 'IN', $values);
            if ($activeOnly && $this->definition->activeColumn !== '') {
                $query = $query->where($this->definition->activeColumn, 1);
            }

            return $query->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    protected function fetchById(string $table, string $pk, int $id): ?array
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

    /** @return array<string, mixed>|null */
    protected function fetchCategoryRow(array $row): ?array
    {
        $def = $this->definition;
        $catId = (int) ($row[$def->categoryFk] ?? 0);
        if ($catId <= 0 || $def->categoryTable === null) {
            return null;
        }

        return $this->fetchById($def->categoryTable, $def->categoryPk, $catId);
    }
}
