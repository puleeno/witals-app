<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite\Handlers;

use App\Foundation\Application;
use App\Http\Routing\Fallthrough;
use Modules\RewriteUrl\Contracts\ObjectHandlerInterface;
use Modules\RewriteUrl\Rewrite\RewriteMatch;
use Witals\Framework\Http\Request;

/**
 * Adapter: turns any action shape a data type may declare —
 * [Controller::class, 'method'], Closure, invokable object/class —
 * into the uniform ObjectHandlerInterface.
 */
final class ControllerHandlerAdapter implements ObjectHandlerInterface
{
    public function __construct(
        private readonly Application $app,
        private readonly mixed $action,
    ) {
    }

    public function handle(RewriteMatch $match, Request $request): mixed
    {
        $args = array_merge(['request' => $request], $match->params());
        $action = $this->action;

        if ($action instanceof \Closure) {
            return $this->app->call($action, $args);
        }

        if (is_array($action) && count($action) === 2) {
            [$controller, $method] = $action;
            if (is_string($controller)) {
                $controller = $this->app->make($controller);
            }

            return $this->app->call([$controller, $method], $args);
        }

        if (is_string($action) && class_exists($action)) {
            $instance = $this->app->make($action);
            if (method_exists($instance, '__invoke')) {
                return $this->app->call([$instance, '__invoke'], $args);
            }
        }

        if ($action instanceof ObjectHandlerInterface) {
            return $action->handle($match, $request);
        }

        return Fallthrough::instance();
    }
}
