<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Foundation\Application;
use App\Foundation\Embroidery\Builder\FileBuilderStorage;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class EmbroideryApiController extends AbstractController
{
    public function __construct(private readonly Application $app)
    {
    }

    private function storage(): FileBuilderStorage
    {
        $dataDir = (string) (getenv('EMBROIDERY_DATA_DIR') ?: $this->app->basePath('builder/data'));
        $publicDir = $this->app->basePath('builder/public');
        return new FileBuilderStorage($dataDir, $publicDir);
    }

    public function config(Request $request): Response
    {
        $store = $this->storage()->getJsonFile('store.json', []);
        return Response::json([
            'ok' => true,
            'engine' => 'php',
            'apiBase' => '/api',
            'assetBase' => '/builder-assets',
            'schemes' => $store['schemes'] ?? [],
            'siteChrome' => $store['siteChrome'] ?? null,
        ]);
    }

    public function listPages(Request $request): Response
    {
        return Response::json($this->storage()->listPages());
    }

    public function getPage(Request $request, string $id): Response
    {
        $page = $this->storage()->getPage($id);
        if ($page === null) {
            return Response::json(['error' => 'Page not found'], 404);
        }
        return Response::json($page);
    }

    public function savePage(Request $request, string $id): Response
    {
        $raw = (string) file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return Response::json(['error' => 'Invalid JSON payload'], 400);
        }
        $saved = $this->storage()->savePage($id, $data);
        return Response::json($saved);
    }

    public function schemes(Request $request): Response
    {
        return Response::json($this->storage()->getJsonFile('schemes.json', []));
    }

    public function siteChrome(Request $request): Response
    {
        return Response::json($this->storage()->getJsonFile('site-chrome.json', []));
    }

    public function templates(Request $request): Response
    {
        return Response::json($this->storage()->listTemplates());
    }

    public function media(Request $request): Response
    {
        return Response::json($this->storage()->getJsonFile('media.json', ['items' => []]));
    }

    public function shape(Request $request, string $name): Response
    {
        $svg = $this->storage()->getShapeSvg($name);
        if ($svg === null) {
            return Response::html('Shape not found', 404);
        }
        return new Response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function exportPage(Request $request, string $id): Response
    {
        $page = $this->storage()->getPage($id);
        if ($page === null) {
            return Response::json(['error' => 'Page not found'], 404);
        }
        return Response::json([
            'id' => $id,
            'page' => $page,
        ]);
    }

    public function revisions(Request $request, string $id): Response
    {
        return Response::json([]);
    }
}
