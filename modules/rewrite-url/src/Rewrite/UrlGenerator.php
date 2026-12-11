<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

use Modules\RewriteUrl\Rewrite\UrlStrategies\FormatUrlBuildStrategy;
use Modules\RewriteUrl\Rewrite\UrlStrategies\StoredUrlBuildStrategy;
use Modules\RewriteUrl\Rewrite\UrlStrategies\UrlBuildStrategy;

/**
 * Reverse routing — object (type + id or row) -> public URL.
 *
 * Strategies run in priority order (stored URL, then datatype format), so
 * an object with its own registered URL always wins over the generic
 * format. Categorized rows get their category prefix resolved from the DB
 * when the row does not carry 'category_url'.
 */
final class UrlGenerator
{
    /** @var array<int, UrlBuildStrategy> */
    private array $strategies;

    /**
     * @param array<int, UrlBuildStrategy>|null $strategies custom strategy set
     */
    public function __construct(
        private readonly ObjectUrlRegistry $objects,
        private readonly DataTypeRegistry $types,
        ?array $strategies = null,
    ) {
        $this->strategies = $strategies ?? [
            new StoredUrlBuildStrategy(),
            new FormatUrlBuildStrategy(),
        ];
        usort($this->strategies, static fn ($a, $b) => $a->priority() <=> $b->priority());
    }

    /** Plug another URL-building strategy (runs by its priority). */
    public function addStrategy(UrlBuildStrategy $strategy): void
    {
        $this->strategies[] = $strategy;
        usort($this->strategies, static fn ($a, $b) => $a->priority() <=> $b->priority());
    }

    /**
     * Public URL for an object given as a DB row or a primary key.
     *
     * @param array<string, mixed>|int $object row or id
     * @param array<string, mixed> $params format params / overrides
     *        ('category_url' sets the prefix for categorized types)
     */
    public function url(string $type, array|int $object, array $params = []): ?string
    {
        $definition = $this->types->definition($type) ?? $this->objects->definition($type);
        if ($definition === null) {
            return null;
        }

        $row = is_int($object)
            ? ($this->objects->find($type, $object) ?? [])
            : $object;
        if (is_int($object)) {
            $params['id'] ??= $object;
        }

        $row = $this->withCategoryUrl($definition, $row, $params);

        foreach ($this->strategies as $strategy) {
            $url = $strategy->build($definition, $row, $params);
            if ($url !== null && $url !== '') {
                return $url;
            }
        }

        return null;
    }

    /**
     * The object's own stored/registered URL only (tier 2), null otherwise.
     *
     * @param array<string, mixed>|int $object
     */
    public function objectUrl(string $type, array|int $object, ?string $categoryUrl = null): ?string
    {
        $params = $categoryUrl !== null ? ['category_url' => $categoryUrl] : [];

        return $this->url($type, $object, $params);
    }

    /**
     * URL from the data type's common format only (tier 3).
     *
     * @param array<string, mixed> $params
     */
    public function typeUrl(string $type, array $params = []): ?string
    {
        $definition = $this->types->definition($type) ?? $this->objects->definition($type);

        return $definition?->formatUrl($params);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function withCategoryUrl(DataTypeDefinition $definition, array $row, array $params): array
    {
        if ($definition->kind !== DataTypeDefinition::KIND_CATEGORIZED
            || isset($row['category_url']) || isset($params['category_url'])
            || $definition->categoryTable === null
        ) {
            return $row;
        }

        $catId = (int) ($row[$definition->categoryFk] ?? 0);
        if ($catId <= 0) {
            return $row;
        }

        $category = $this->objects->findRow($definition->categoryTable, $definition->categoryPk, $catId);
        if ($category !== null) {
            $url = (string) ($category[$definition->categoryUrlColumn] ?? '');
            // Prefer a registered alias when the stored url does not
            // address the category (e.g. '/' for the synthetic news index).
            if (ObjectUrlRegistry::normalize($url) === '/') {
                $url = $this->objects->explicitSource()->pathFor('category', $catId) ?? $url;
            }
            $row['category_url'] = $url;
        }

        return $row;
    }
}
