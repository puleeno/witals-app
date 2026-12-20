<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Foundation\Application;
use App\Foundation\Embroidery\Rendering\DocumentRenderer;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class EmbroideryPageController extends AbstractController
{
    public function __construct(private readonly Application $app)
    {
    }

    public function show(Request $request, string $id): Response
    {
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $id);
        $dataDir = (string) (getenv('EMBROIDERY_DATA_DIR') ?: ($this->app->basePath('builder/data')));
        $file = $dataDir . '/' . $id . '.page.json';
        if (!is_file($file)) {
            return Response::html('<h1>404</h1><p>Page not found: ' . htmlspecialchars($id) . '</p>', 404);
        }
        $page = json_decode((string) file_get_contents($file), true);
        if (!is_array($page)) {
            return Response::html('<h1>500</h1><p>Invalid page JSON.</p>', 500);
        }

        $renderer = new DocumentRenderer();
        $html = $renderer->render($page);

        return Response::html($html);
    }
}
