<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Controllers;

use App\Foundation\Application;
use App\Http\Routing\Fallthrough;
use Modules\RewriteUrl\Rewrite\DataTypeRegistry;
use Modules\RewriteUrl\Rewrite\Handlers\HandlerFactory;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;

/**
 * Tier-2 entry point (PRIORITY_OBJECT): catches every GET path that code
 * routes (PRIORITY_MODULE / PRIORITY_NATIVE) did not claim, resolves it
 * through the tier-2 resolver chain, and either renders the owning object
 * through its (adapted) handler or falls through to the datatype tier.
 */
class RewriteController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly ObjectUrlRegistry $objects,
        private readonly DataTypeRegistry $types,
    ) {
    }

    public function object(Request $request, string $path = ''): mixed
    {
        $match = $this->objects->resolve('/' . ltrim($path, '/'));
        if ($match === null) {
            return Fallthrough::instance();
        }

        $action = $match->handler ?? $this->types->objectHandlerFor($match->type);
        $handler = HandlerFactory::adapt($this->app, $action);
        if ($handler === null) {
            return Fallthrough::instance();
        }

        return $handler->handle($match, $request);
    }
}
