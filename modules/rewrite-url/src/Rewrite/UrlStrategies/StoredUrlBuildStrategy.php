<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\UrlStrategies;

use Modules\RewriteUrl\Rewrite\DataTypeDefinition;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;

/**
 * Tier-2 URL building: the object's own stored URL.
 *  - path kind:        stored url is the full path.
 *  - categorized kind: category prefix + stored slug.
 */
final class StoredUrlBuildStrategy implements UrlBuildStrategy
{
    public function priority(): int
    {
        return 10;
    }

    public function build(DataTypeDefinition $definition, array $row, array $params): ?string
    {
        if ($definition->kind === DataTypeDefinition::KIND_EXPLICIT) {
            return null;
        }

        $stored = (string) ($row[$definition->urlColumn] ?? '');
        if ($stored === '') {
            return null;
        }

        if ($definition->kind === DataTypeDefinition::KIND_PATH) {
            return ObjectUrlRegistry::normalize($stored);
        }

        $prefix = (string) ($params['category_url'] ?? $row['category_url'] ?? '');

        return ObjectUrlRegistry::normalize(
            rtrim($prefix, '/') . '/' . ltrim($stored, '/')
        );
    }
}
