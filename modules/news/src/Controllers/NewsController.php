<?php

declare(strict_types=1);

namespace Modules\News\Controllers;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class NewsController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
    }

    /**
     * GET /news — danh sách tin tức, render bằng Stempler.
     */
    public function index(Request $request): Response
    {
        $items = [];
        try {
            $rows = $this->dbal->database()
                ->select()->from('content')
                ->where('type', 'news')
                ->where('is_active', 1)
                ->orderBy('published_at', 'DESC')
                ->limit(20)
                ->fetchAll();
            $items = \App\Support\Legacy::mapAll($rows, 'content');
        } catch (\Throwable) {
            $items = [];
        }

        return Response::html($this->render('news/index', [
            'items'      => $items,
            'cat'        => null,
            'page_title' => 'Tin tức',
        ]));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $view, array $data): string
    {
        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);
        $site = $this->app->make(\App\Foundation\Site\SiteContext::class)->build();
        $base = array_merge($site, $data);

        return $factory->make('layouts/base', array_merge($base, ['content' => $factory->make($view, $base)->render()]))->render();
    }

    private function table(): string
    {
        // Bảng `content` (type=news) thay cho legacy `news`
        return 'content';
    }

    /**
     * GET /tin-tuc/{id|slug} — chi tiết (id hoặc slug trong cột url).
     */
    public function show(Request $request, string $id): Response
    {
        $item = null;
        try {
            $db = $this->dbal->database();
            if (ctype_digit($id)) {
                $rows = $db->select()->from('content')
                    ->where('type', 'news')->where('id', (int) $id)->limit(1)->fetchAll();
            } else {
                $slug = rawurldecode($id);
                $rows = $db->select()->from('content')
                    ->where('type', 'news')->where('url', $slug)->limit(1)->fetchAll();
            }
            $rows = \App\Support\Legacy::mapAll($rows, 'content');
            $item = $rows[0] ?? null;
        } catch (\Throwable) {
            $item = null;
        }

        if ($item === null) {
            return Response::html($this->render('news/index', [
                'items' => [], 'cat' => null, 'page_title' => 'Không tìm thấy tin tức',
            ]), 404);
        }

        return Response::html($this->render('news/show', array_merge($item, [
            'item'       => $item,
            'items'      => ['lstOther' => []],
            'page_title' => (string) ($item['name'] ?? ''),
        ])));
    }
}