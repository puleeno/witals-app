<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Sources;

use Modules\RewriteUrl\Rewrite\DataTypeDefinition;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;

/**
 * Categorized-slug strategy: the row's url column is a slug inside a
 * category; the public path is category.url + slug
 * (product.url 'cay-dua.html' in '/cay-gia/' -> '/cay-gia/cay-dua.html').
 *
 * Alias addressing is also accepted: when the path's first segment names
 * the row's category through an alias that differs from its stored url
 * (e.g. synthetic '/tin-tuc/' for category 46 whose stored url is '/'),
 * the segment resolving to the row's own category id is accepted. Alias
 * lookup delegates to the explicit source, so registered aliases and DB
 * category rows share one code path.
 */
final class CategorizedSlugUrlSource extends AbstractTableUrlSource
{
    public function __construct(
        \Cycle\Database\DatabaseProviderInterface|null $dbal,
        DataTypeDefinition $definition,
        private readonly ?ExplicitUrlSource $explicit = null,
    ) {
        parent::__construct($dbal, $definition);
    }

    public function priority(): int
    {
        return 30;
    }

    protected function candidates(string $path): array
    {
        $def = $this->definition;
        $slug = basename($path);
        if ($slug === '' || $slug === '.') {
            return [];
        }

        return $this->fetchWhereIn(
            $def->table,
            $def->urlColumn,
            array_values(array_unique([$slug, trim($path, '/')])),
        );
    }

    protected function matchParams(array $row, string $path): ?array
    {
        $def = $this->definition;
        $storedSlug = (string) ($row[$def->urlColumn] ?? '');
        if ($storedSlug === '') {
            return null;
        }

        $categoryRow = $this->fetchCategoryRow($row);
        $categoryUrl = (string) ($categoryRow[$def->categoryUrlColumn] ?? '');

        $built = array_values(array_unique(array_filter([
            ObjectUrlRegistry::normalize($categoryUrl . $storedSlug),
            ObjectUrlRegistry::normalize('/' . $storedSlug),
            ObjectUrlRegistry::normalize($storedSlug),
        ], static fn (string $p) => $p !== '/')));

        $categorySegment = null;
        if (!in_array($path, $built, true)) {
            $segments = explode('/', trim($path, '/'));
            $catId = (int) ($row[$def->categoryFk] ?? 0);
            if (count($segments) > 1 && $catId > 0
                && $this->categoryIdForAlias($segments[0]) === $catId
            ) {
                $categorySegment = $segments[0];
            }
            if ($categorySegment === null) {
                return null;
            }
        }

        return [
            'slug' => $storedSlug,
            'category' => $categorySegment
                ?? (trim($categoryUrl, '/') !== '' ? explode('/', trim($categoryUrl, '/'))[0] : null),
            'alias' => null,
            'category_row' => $categoryRow,
        ];
    }

    private function categoryIdForAlias(string $alias): ?int
    {
        $explicitId = $this->explicit?->idForAlias($alias);
        if ($explicitId !== null) {
            return $explicitId;
        }

        $def = $this->definition;
        if ($def->categoryTable === null) {
            return null;
        }

        $rows = $this->fetchWhereIn(
            $def->categoryTable,
            $def->categoryUrlColumn,
            ['/' . $alias . '/', '/' . $alias, $alias . '/', $alias],
        );

        return isset($rows[0][$def->categoryPk]) ? (int) $rows[0][$def->categoryPk] : null;
    }
}
