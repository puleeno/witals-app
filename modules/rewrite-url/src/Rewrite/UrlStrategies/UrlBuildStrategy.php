<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\UrlStrategies;

use Modules\RewriteUrl\Rewrite\DataTypeDefinition;

/**
 * Strategy for building an object's public URL. UrlGenerator tries the
 * strategies in priority order: the object's own stored URL first
 * (tier 2), the data type's common format last (tier 3).
 */
interface UrlBuildStrategy
{
    /**
     * @param array<string, mixed> $row object row ('category_url' is
     *        pre-filled for categorized types when known)
     * @param array<string, mixed> $params format params / overrides
     */
    public function build(DataTypeDefinition $definition, array $row, array $params): ?string;

    /** Lower runs first. */
    public function priority(): int;
}
