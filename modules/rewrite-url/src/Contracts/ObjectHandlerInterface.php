<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Contracts;

use Modules\RewriteUrl\Rewrite\RewriteMatch;
use Witals\Framework\Http\Request;

/**
 * Uniform rendering target for a resolved object. Any action shape
 * ([Controller::class, 'method'], Closure, invokable) is adapted to this
 * interface by HandlerFactory, so strategies and the controller never care
 * how a data type's handler was declared.
 */
interface ObjectHandlerInterface
{
    /**
     * @return mixed a Response (normal case) or the Fallthrough sentinel
     *               when the handler declines the match
     */
    public function handle(RewriteMatch $match, Request $request): mixed;
}
