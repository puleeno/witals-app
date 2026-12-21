<?php

declare(strict_types=1);

use Witals\Framework\Http\Response;

/*
|--------------------------------------------------------------------------
| Web routes (Witals lane)
|--------------------------------------------------------------------------
| Site pages (/, /san-pham/..., /tin-tuc/...) are handled by the legacy
| runner in legacy/site.php before Witals dispatches, so only framework
| level pages live here. The file is required from
| RouteServiceProvider::loadRoutes() with $router in scope.
*/

$router->get('/health', static function () {
    return Response::json([
        'status' => 'ok',
        'time' => date('c'),
        'php' => PHP_VERSION,
    ]);
});

$router->get('/info', static function () {
    return Response::json([
        'app' => (string) config('app.name', 'xanhvina'),
        'env' => (string) config('app.env', 'production'),
        'debug' => (bool) config('app.debug', false),
    ]);
});

$router->post('/api/markdown/preview', static function (\Witals\Framework\Http\Request $request) {
    $json = $request->getJson();
    $body = is_array($json) ? ($json['markdown'] ?? '') : '';
    if (!is_string($body)) {
        $body = (string) file_get_contents('php://input');
    }

    return Response::json(['html' => \App\Foundation\Support\Markdown::render($body)]);
});

// Embroidery (page builder) rendered by PHP Elementor-style engine
$router->get('/embroidery/{id}', [\App\Http\Controllers\EmbroideryPageController::class, 'show']);

// UX builder (Context Builder) — serves the Embroidery editor for a template id
$router->get('/builder', [\App\Http\Controllers\EmbroideryBuilderController::class, 'index']);
$router->get('/builder/{id}', [\App\Http\Controllers\EmbroideryBuilderController::class, 'show']);
$router->get('/ux-builder', [\App\Http\Controllers\EmbroideryBuilderController::class, 'index']);
$router->get('/ux-builder/{id}', [\App\Http\Controllers\EmbroideryBuilderController::class, 'show']);
$router->get('/preview.html', [\App\Http\Controllers\EmbroideryBuilderController::class, 'preview']);

// Embroidery PHP API (Island JS <-> PHP API)
$router->get('/api/config', [\App\Http\Controllers\EmbroideryApiController::class, 'config']);
$router->get('/api/pages', [\App\Http\Controllers\EmbroideryApiController::class, 'listPages']);
$router->get('/api/pages/{id}', [\App\Http\Controllers\EmbroideryApiController::class, 'getPage']);
$router->get('/api/pages/{id}/revisions', [\App\Http\Controllers\EmbroideryApiController::class, 'revisions']);
$router->post('/api/pages/{id}', [\App\Http\Controllers\EmbroideryApiController::class, 'savePage']);
$router->put('/api/pages/{id}', [\App\Http\Controllers\EmbroideryApiController::class, 'savePage']);
$router->get('/api/schemes', [\App\Http\Controllers\EmbroideryApiController::class, 'schemes']);
$router->get('/api/site-chrome', [\App\Http\Controllers\EmbroideryApiController::class, 'siteChrome']);
$router->get('/api/templates', [\App\Http\Controllers\EmbroideryApiController::class, 'templates']);
$router->get('/api/media', [\App\Http\Controllers\EmbroideryApiController::class, 'media']);
$router->get('/api/shapes/{name}', [\App\Http\Controllers\EmbroideryApiController::class, 'shape']);
$router->get('/api/export/{id}', [\App\Http\Controllers\EmbroideryApiController::class, 'exportPage']);
