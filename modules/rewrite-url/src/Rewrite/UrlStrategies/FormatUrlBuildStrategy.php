<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\UrlStrategies;

use Modules\RewriteUrl\Rewrite\DataTypeDefinition;

/**
 * Tier-3 URL building: fill the data type's common format with params.
 * Row values double as params, so url('product', $row) works when the row
 * carries 'cat'/'category' + 'slug'/'url' keys.
 */
final class FormatUrlBuildStrategy implements UrlBuildStrategy
{
    public function priority(): int
    {
        return 20;
    }

    public function build(DataTypeDefinition $definition, array $row, array $params): ?string
    {
        if ($definition->formats === []) {
            return null;
        }

        $merged = array_merge($row, $params);
        // Row keys under their stored names feed format placeholders.
        $merged['slug'] ??= $row[$definition->urlColumn] ?? null;
        $merged['alias'] ??= $params['alias'] ?? $row['alias'] ?? null;
        $merged['cat'] ??= $params['category_url'] ?? $row['category_url'] ?? null;
        if (isset($merged['id']) && !isset($params['id'])) {
            $merged['id'] = $row[$definition->pk] ?? $merged['id'];
        }

        return $definition->formatUrl($merged);
    }
}
