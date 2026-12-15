<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Sources;

use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;

/**
 * Stored-path strategy: the row's url column IS the object's full public
 * path (e.g. category.url = '/cay-gia/', taxonomy term URLs).
 */
final class StoredPathUrlSource extends AbstractTableUrlSource
{
    public function priority(): int
    {
        return 20;
    }

    protected function candidates(string $path): array
    {
        $def = $this->definition;
        $trimmed = trim($path, '/');
        $variants = array_values(array_unique([
            $path,
            $path . '/',
            '/' . $trimmed,
            '/' . $trimmed . '/',
            $trimmed,
        ]));

        return $this->fetchWhereIn($def->table, $def->urlColumn, $variants);
    }

    protected function matchParams(array $row, string $path): ?array
    {
        $def = $this->definition;
        $stored = ObjectUrlRegistry::normalize((string) ($row[$def->urlColumn] ?? ''));
        if ($stored !== $path) {
            return null;
        }

        $trimmed = trim($path, '/');

        return [
            'slug' => null,
            'category' => null,
            'alias' => $trimmed !== '' ? explode('/', $trimmed)[0] : null,
            'category_row' => null,
        ];
    }
}
