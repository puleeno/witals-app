<?php

declare(strict_types=1);

namespace App\Http\Routing\Contracts;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

interface RouteRegistryInterface
{
    /**
     * Priority tiers, evaluated in ascending order:
     *
     *  0 MODULE   — code routes from framework/module providers
     *  1 NATIVE   — code routes from routes/web.php, routes/api.php, app providers
     *  2 OBJECT   — rewrite tier 2: each object (post/product/news/page/term)
     *               registers/resolves its own URL
     *  3 DATATYPE — rewrite tier 3: common URL format per data type
     *  4 HOOK     — extension points registered after rewrite tiers
     *  5 FALLBACK — rewrite tier 4: final catch-all (404)
     */
    public const PRIORITY_MODULE = 0;
    public const PRIORITY_NATIVE = 1;
    public const PRIORITY_OBJECT   = 2;
    public const PRIORITY_DATATYPE = 3;
    public const PRIORITY_HOOK     = 4;
    public const PRIORITY_FALLBACK = 5;

    public function addRoute(string $method, string $path, mixed $action, int $priority = self::PRIORITY_NATIVE, array $options = []): void;
    public function addRoutes(array $routes, int $priority = self::PRIORITY_NATIVE): void;
    public function match(Request $request, ?int $maxPriority = null, ?string $path = null, int $minPriority = 0): ?array;
    public function dispatch(Request $request, ?string $path = null): ?Response;
    public function runActionOrFallthrough(mixed $action, Request $request, array $params = []): mixed;
    public function getAll(): array;
    public function clear(): void;
}
