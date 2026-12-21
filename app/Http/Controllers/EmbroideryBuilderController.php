<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Foundation\Application;
use App\Foundation\Embroidery\Builder\BuilderContext;
use App\Foundation\Embroidery\Builder\BuilderShellRenderer;
use App\Foundation\Embroidery\Builder\FileBuilderStorage;
use App\Foundation\Embroidery\BuilderTemplateResolver;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class EmbroideryBuilderController extends AbstractController
{
    public function __construct(private readonly Application $app)
    {
    }

    /**
     * Resolve the template id from the current (or 'from') request context and
     * serve the builder shell via PHP.
     */
    public function index(Request $request): Response
    {
        $from = $request->query('from');
        if (!is_string($from) || $from === '') {
            $from = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
        }
        $id = BuilderTemplateResolver::fromPath($from);

        return $this->renderBuilder($id);
    }

    /**
     * Serve the builder shell for an explicit template id.
     */
    public function show(Request $request, string $id): Response
    {
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $id);
        if ($id === '') {
            $id = BuilderTemplateResolver::fromPath(null);
        }

        return $this->renderBuilder($id);
    }

    /**
     * Serve the builder preview iframe shell via PHP.
     */
    public function preview(Request $request): Response
    {
        $previewFile = $this->app->basePath('builder/public/preview.html');
        if (!is_file($previewFile)) {
            return Response::html('<h1>404</h1><p>Preview not found.</p>', 404);
        }

        $renderer = new BuilderShellRenderer();
        return Response::html($renderer->renderPreview($previewFile, '/builder-assets'));
    }

    private function renderBuilder(string $id): Response
    {
        $indexFile = $this->app->basePath('builder/public/index.html');
        if (!is_file($indexFile)) {
            return Response::html('<h1>404</h1><p>Builder not found.</p>', 404);
        }

        $dataDir = (string) (getenv('EMBROIDERY_DATA_DIR') ?: $this->app->basePath('builder/data'));
        $publicDir = $this->app->basePath('builder/public');
        $storage = new FileBuilderStorage($dataDir, $publicDir);
        $initialPage = $storage->getPage($id) ?? ['id' => $id, 'title' => ucfirst($id), 'elements' => []];

        $context = new BuilderContext(
            templateId: $id,
            assetBaseUrl: '/builder-assets',
            apiBaseUrl: '/api',
            initialPageData: $initialPage,
        );

        $renderer = new BuilderShellRenderer();
        $html = $renderer->renderIndex($indexFile, $context);

        return Response::html($html);
    }
}
