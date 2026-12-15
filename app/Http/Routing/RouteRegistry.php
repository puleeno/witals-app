<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Witals\Framework\Application;
use Witals\Framework\Contracts\ResettableInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use App\Http\Routing\Contracts\RouteRegistryInterface;

class RouteRegistry implements RouteRegistryInterface, ResettableInterface
{
    protected array $routes = [];
    protected array $compiled = [];
    protected array $named = [];
    protected bool $indexed = false;

    protected array $staticIndex = [];
    protected array $dynamicIndex = [];

    protected array $middleware = [];

    protected const PARAM_REGEX = '/\{(\w+)(\??)(?::((?:[^{}]|\{[^{}]*\})+))?\}/';

    protected string $cachePath = '';
    protected bool $cacheEnabled = false;

    public function __construct(
        protected Application $app,
    ) {
        for ($i = 0; $i <= self::PRIORITY_FALLBACK; $i++) {
            $this->routes[$i] = [];
        }
    }

    public function enableCache(string $path): void
    {
        $this->cachePath = $path;
        $this->cacheEnabled = true;
    }

    public function addMiddleware(string $middleware): void
    {
        $this->middleware[] = ['middleware' => $middleware];
    }

    public function addMiddlewareFor(string $middleware, array|string $only, ?array $except = null): void
    {
        $entry = ['middleware' => $middleware];
        if (is_string($only)) $only = [$only];
        if ($only !== []) $entry['only'] = $only;
        if ($except !== null) {
            if (is_string($except)) $except = [$except];
            $entry['except'] = $except;
        }
        $this->middleware[] = $entry;
    }

    public function setMiddleware(array $middleware): void
    {
        $normalized = [];
        foreach ($middleware as $key => $entry) {
            if (is_string($entry)) {
                $normalized[] = ['middleware' => $entry];
            } elseif (is_array($entry) && isset($entry['middleware'])) {
                $normalized[] = $entry;
            } elseif (is_array($entry) && isset($entry[0])) {
                $normalized[] = ['middleware' => $entry[0]];
            }
        }
        $this->middleware = $normalized;
    }

    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    public function addRoute(string $method, string $path, mixed $action, int $priority = self::PRIORITY_NATIVE, array $options = []): void
    {
        $path = '/' . ltrim($path, '/');
        $method = strtoupper($method);
        $name = $options['name'] ?? null;

        $entry = [
            'method' => $method,
            'path' => $path,
            'action' => $action,
            'options' => $options,
            'name' => $name,
            'pattern' => null,
            'params' => $this->parseParams($path),
            'static' => !str_contains($path, '{'),
            'priority' => $priority,
        ];

        $this->routes[$priority][] = $entry;

        if ($name !== null) {
            $this->named[$name] = ['method' => $method, 'path' => $path, 'options' => $options];
        }

        $this->compiled = [];
        $this->indexed = false;
    }

    public function addRoutes(array $routes, int $priority = self::PRIORITY_NATIVE): void
    {
        foreach ($routes as $route) {
            $this->addRoute(
                method: $route['method'] ?? 'GET',
                path: $route['path'] ?? '/',
                action: $route['action'] ?? null,
                priority: $route['priority'] ?? $priority,
                options: $route['options'] ?? [],
            );
        }
    }

    public function match(Request $request, ?int $maxPriority = null, ?string $path = null, int $minPriority = 0): ?array
    {
        $method = strtoupper($request->method());
        $path = $path ?? '/' . ltrim($request->path(), '/');
        $maxP = $maxPriority ?? self::PRIORITY_FALLBACK;
        $minP = max(0, $minPriority);

        $this->ensureIndexed();

        for ($p = $minP; $p <= $maxP; $p++) {
            if (isset($this->staticIndex[$p][$method][$path])) {
                return $this->buildMatch($this->staticIndex[$p][$method][$path], []);
            }

            if (!isset($this->dynamicIndex[$p][$method])) {
                continue;
            }

            foreach ($this->dynamicIndex[$p][$method] as $group) {
                if (!str_starts_with($path, $group['prefix'])) {
                    continue;
                }
                if (preg_match($group['regex'], $path, $matches)) {
                    if (isset($group['route'])) {
                        return $this->buildMatch(
                            $group['route'],
                            $this->extractParams($group['paramNames'], $matches)
                        );
                    }
                    foreach ($group['branches'] as $branch) {
                        $match = true;
                        foreach ($branch['paramNames'] as $name) {
                            if (!isset($matches[$name]) || $matches[$name] === '') {
                                $match = false;
                                break;
                            }
                        }
                        if ($match) {
                            return $this->buildMatch(
                                $branch['route'],
                                $this->extractParams($branch['paramNames'], $matches)
                            );
                        }
                    }
                }
            }
        }

        return null;
    }

    public function dispatch(Request $request, ?string $path = null): ?Response
    {
        if ($this->match($request, null, $path) === null) {
            return null;
        }

        // Tiered dispatch: priorities are tried in ascending order. An action
        // may return the Fallthrough sentinel to let the next tier (object ->
        // datatype -> hook -> fallback/404) handle the request.
        $destination = function (Request $request) use ($path) {
            for ($p = 0; $p <= self::PRIORITY_FALLBACK; $p++) {
                $matched = $this->match($request, $p, $path, $p);
                if ($matched === null) {
                    continue;
                }
                $result = $this->runActionOrFallthrough($matched['action'], $request, $matched['params']);
                if ($result instanceof Fallthrough) {
                    continue;
                }
                return $result instanceof Response ? $result : $this->toResponse($result);
            }

            return Response::html('Not Found', 404);
        };

        if ($this->middleware === []) {
            return $destination($request);
        }

        $matchedPath = '/' . ltrim($path ?? $request->path(), '/');

        return $this->runMiddlewarePipeline($request, $matchedPath, $this->middleware, $destination);
    }

    protected function runMiddlewarePipeline(Request $request, string $path, array $pipeline, callable $destination, int $index = 0): Response
    {
        $middleware = $pipeline[$index] ?? null;

        if ($middleware === null) {
            return $destination($request);
        }

        if (is_string($middleware)) {
            $middleware = ['middleware' => $middleware];
        }

        if (isset($middleware['only'])) {
            $matches = false;
            foreach ((array) $middleware['only'] as $pattern) {
                if (str_starts_with($path, $pattern)) {
                    $matches = true;
                    break;
                }
            }
            if (!$matches) {
                return $this->runMiddlewarePipeline($request, $path, $pipeline, $destination, $index + 1);
            }
        }

        if (isset($middleware['except'])) {
            foreach ((array) $middleware['except'] as $pattern) {
                if (str_starts_with($path, $pattern)) {
                    return $this->runMiddlewarePipeline($request, $path, $pipeline, $destination, $index + 1);
                }
            }
        }

        $next = function (Request $nextRequest) use ($path, $pipeline, $destination, $index) {
            return $this->runMiddlewarePipeline($nextRequest, $path, $pipeline, $destination, $index + 1);
        };

        if (isset($middleware['middleware'])) {
            $instance = $this->app->make($middleware['middleware']);
            if (method_exists($instance, 'handle')) {
                return $instance->handle($request, $next);
            }
        }

        if ($middleware instanceof \Closure) {
            return $middleware($request, $next);
        }

        throw new \RuntimeException("Invalid middleware: " . json_encode($middleware));
    }

    public function getAll(): array
    {
        $all = [];
        for ($p = 0; $p <= self::PRIORITY_FALLBACK; $p++) {
            if (isset($this->routes[$p])) {
                foreach ($this->routes[$p] as $route) {
                    $all[] = $route;
                }
            }
        }
        return $all;
    }

    public function clear(): void
    {
        for ($i = 0; $i <= self::PRIORITY_FALLBACK; $i++) {
            $this->routes[$i] = [];
        }
        $this->compiled = [];
        $this->named = [];
        $this->staticIndex = [];
        $this->dynamicIndex = [];
        $this->indexed = false;
    }

    public function reset(): void
    {
        $this->clear();
    }

    public function runAction(mixed $action, Request $request, array $params = []): Response
    {
        $result = $this->runActionOrFallthrough($action, $request, $params);

        if ($result instanceof Fallthrough) {
            return Response::html('Not Found', 404);
        }

        return $result instanceof Response ? $result : $this->toResponse($result);
    }

    /**
     * Run an action without converting its result. Returning the
     * Fallthrough sentinel lets the tiered dispatcher continue to the
     * next priority tier.
     */
    public function runActionOrFallthrough(mixed $action, Request $request, array $params = []): mixed
    {
        if ($action instanceof \Closure) {
            return $this->app->call($action, array_merge(['request' => $request], $params));
        }

        if (is_array($action) && count($action) === 2) {
            [$controller, $method] = $action;
            if (is_string($controller)) {
                $controller = $this->app->make($controller);
            }
            return $this->app->call([$controller, $method], array_merge(['request' => $request], $params));
        }

        if (is_string($action) && class_exists($action)) {
            $instance = $this->app->make($action);
            if (method_exists($instance, '__invoke')) {
                return $this->app->call([$instance, '__invoke'], array_merge(['request' => $request], $params));
            }
        }

        return $action;
    }

    public function url(string $name, array $params = []): ?string
    {
        if (!isset($this->named[$name])) {
            return null;
        }

        $path = $this->named[$name]['path'];

        foreach ($params as $key => $value) {
            $path = str_replace(
                ['{' . $key . '}', '{' . $key . '?}', '{' . $key . '?::' . $this->extractConstraint($path, $key) . '}'],
                (string) $value,
                $path
            );
        }

        $path = preg_replace('/\{(\w+)\??(?::(?:[^{}]|\{[^{}]*\})+)?\}/', '', $path);
        $path = preg_replace('#/+#', '/', $path);
        $path = rtrim($path, '/') ?: '/';

        return $path;
    }

    protected function ensureIndexed(): void
    {
        if ($this->indexed) {
            return;
        }

        if ($this->cacheEnabled && $this->loadCache()) {
            $this->indexed = true;
            return;
        }

        $this->staticIndex = [];
        $this->dynamicIndex = [];

        for ($p = 0; $p <= self::PRIORITY_FALLBACK; $p++) {
            foreach ($this->routes[$p] ?? [] as $route) {
                $m = $route['method'];

                if ($route['static']) {
                    $this->staticIndex[$p][$m][$route['path']] = $route;
                } else {
                    $this->dynamicIndex[$p][$m][] = [
                        'prefix' => $this->extractPrefix($route['path']),
                        'regex' => $this->compile($route['path']),
                        'route' => $route,
                        'paramNames' => $route['params'],
                    ];
                }
            }

            foreach ($this->dynamicIndex[$p] ?? [] as $m => &$groups) {
                usort($groups, fn($a, $b) => strlen($b['prefix']) <=> strlen($a['prefix']));

                $merged = [];
                foreach ($groups as $g) {
                    $key = $g['prefix'] . "\0" . $this->countCaptureGroups($g['regex']);
                    $merged[$key][] = $g;
                }
                $groups = [];
                foreach ($merged as $entries) {
                    if (count($entries) === 1) {
                        $groups[] = $entries[0];
                    } else {
                        $sharedPrefix = $entries[0]['prefix'];
                        $branches = [];
                        $branchList = [];
                        foreach ($entries as $e) {
                            $fullBody = substr($e['regex'], 2, -3);
                            $branchBody = substr($fullBody, strlen($sharedPrefix));
                            $branches[] = $branchBody;
                            $branchList[] = [
                                'route' => $e['route'],
                                'paramNames' => $e['paramNames'],
                            ];
                        }
                        $combined = '#^' . preg_quote($sharedPrefix, '#') . '(?|' . implode('|', $branches) . ')$#i';
                        $groups[] = [
                            'prefix' => $sharedPrefix,
                            'regex' => $combined,
                            'branches' => $branchList,
                        ];
                    }
                }
            }
        }

        $this->indexed = true;

        if ($this->cacheEnabled) {
            $this->saveCache();
        }
    }

    protected function saveCache(): void
    {
        for ($p = 0; $p <= self::PRIORITY_FALLBACK; $p++) {
            foreach ($this->routes[$p] ?? [] as $route) {
                if ($route['action'] instanceof \Closure) {
                    return;
                }
            }
        }

        $data = var_export([
            'hash' => $this->routesHash(),
            'staticIndex' => $this->staticIndex,
            'dynamicIndex' => $this->dynamicIndex,
        ], true);

        $dir = dirname($this->cachePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($this->cachePath, '<?php return ' . $data . ';' . PHP_EOL, LOCK_EX);
    }

    protected function loadCache(): bool
    {
        if (!file_exists($this->cachePath)) {
            return false;
        }

        $data = include $this->cachePath;

        if (!is_array($data) || !isset($data['staticIndex'], $data['dynamicIndex'])) {
            return false;
        }

        // Invalidate the cache when the registered route set changed (e.g. a
        // module/provider added routes at runtime, or a stale/empty cache file
        // is left over from an earlier build). This makes route loading
        // self-healing and guarantees module routes are always honoured.
        $expectedHash = $this->routesHash();
        if (!isset($data['hash']) || $data['hash'] !== $expectedHash) {
            return false;
        }

        $this->staticIndex = $data['staticIndex'];
        $this->dynamicIndex = $data['dynamicIndex'];

        return true;
    }

    /**
     * Deterministic fingerprint of the current in-memory route set.
     * Used to detect stale route caches.
     */
    protected function routesHash(): string
    {
        $lines = [];
        for ($p = 0; $p <= self::PRIORITY_FALLBACK; $p++) {
            foreach ($this->routes[$p] ?? [] as $route) {
                $lines[] = $route['method'] . ' ' . $route['path'];
            }
        }
        sort($lines);

        return md5(implode("\n", $lines));
    }

    protected function countCaptureGroups(string $regex): int
    {
        preg_match_all('/\((?!\?)/', $regex, $m);
        return count($m[0]);
    }

    protected function extractPrefix(string $path): string
    {
        $first = strpos($path, '{');
        if ($first === false) {
            return $path;
        }
        $lastSlash = strrpos(substr($path, 0, $first), '/');
        if ($lastSlash === false) {
            return '';
        }
        return substr($path, 0, $lastSlash + 1);
    }

    protected function extractParams(array $paramNames, array $matches): array
    {
        $params = [];
        foreach ($paramNames as $name) {
            if (isset($matches[$name]) && $matches[$name] !== '') {
                $params[$name] = $matches[$name];
            }
        }
        return $params;
    }

    protected function extractConstraint(string $path, string $name): string
    {
        preg_match('/\{' . $name . '\??(?::((?:[^{}]|\{[^{}]*\})+))?\}/', $path, $m);
        return $m[1] ?? '';
    }

    protected function compile(string $path): string
    {
        if (isset($this->compiled[$path])) {
            return $this->compiled[$path];
        }

        $pattern = preg_replace_callback('/\/\{(\w+)\?(?::((?:[^{}]|\{[^{}]*\})+))?\}/', function ($m) {
            $name = $m[1];
            $regex = !empty($m[2]) ? $m[2] : '[^/]+';
            return '(/(?P<' . $name . '>' . $regex . '))?';
        }, $path);

        $pattern = preg_replace_callback('/\{(\w+)(?::((?:[^{}]|\{[^{}]*\})+))?\}/', function ($m) {
            $name = $m[1];
            $regex = !empty($m[2]) ? $m[2] : '[^/]+';
            return '(?P<' . $name . '>' . $regex . ')';
        }, $pattern);

        $pattern = '#^' . $pattern . '$#i';
        $this->compiled[$path] = $pattern;

        return $pattern;
    }

    protected function parseParams(string $path): array
    {
        preg_match_all(self::PARAM_REGEX, $path, $m);
        return array_map(fn($n) => rtrim($n, '?'), $m[1]);
    }

    protected function buildMatch(array $route, array $params): array
    {
        return [
            'action' => $route['action'],
            'params' => $params,
            'priority' => $route['priority'],
            'options' => $route['options'],
            'name' => $route['name'] ?? null,
        ];
    }

    protected function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        if (is_array($result) || is_object($result)) {
            return Response::json($result);
        }

        return Response::html((string) $result);
    }
}
