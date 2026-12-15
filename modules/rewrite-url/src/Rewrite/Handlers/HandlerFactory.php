<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Handlers;

use App\Foundation\Application;
use Modules\RewriteUrl\Contracts\ObjectHandlerInterface;

/**
 * Factory: adapt any declared action to ObjectHandlerInterface.
 * Returns null for actions that cannot be adapted (controller falls
 * through to the next tier in that case).
 */
final class HandlerFactory
{
    public static function adapt(Application $app, mixed $action): ?ObjectHandlerInterface
    {
        if ($action instanceof ObjectHandlerInterface) {
            return $action;
        }

        if ($action instanceof \Closure
            || (is_array($action) && count($action) === 2)
            || (is_string($action) && class_exists($action))
        ) {
            return new ControllerHandlerAdapter($app, $action);
        }

        return null;
    }
}
