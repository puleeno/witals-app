<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Contracts;

use Modules\RewriteUrl\Rewrite\RewriteMatch;

/**
 * Strategy of tier-2 resolution: given a request path, find the object that
 * owns it — or return null to let the next strategy decide.
 *
 * Implementations form a Chain of Responsibility (see ResolverChain):
 * explicit registrations, stored-path tables, categorized slugs, and any
 * custom source a data type plugs in. The first strategy returning a match
 * wins; registering order is by ascending priority.
 */
interface RewriteResolverInterface
{
    public function resolve(string $path): ?RewriteMatch;

    /** Lower runs first within the chain. */
    public function priority(): int;
}
