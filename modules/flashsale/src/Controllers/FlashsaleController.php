<?php

declare(strict_types=1);

namespace Modules\Flashsale\Controllers;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class FlashsaleController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
    }

    public function index(Request $request): Response
    {
        $items = [];
        try {
            $rows = $this->dbal->database()
                ->select()->from($this->table('product'))
                ->where('active', 1)
                ->orderBy('thu_tu', 'ASC')
                ->limit(200)
                ->fetchAll();
            foreach ($rows as $r) {
                if ((float) ($r['pricekm'] ?? 0) > 0) {
                    $items[] = $r;
                }
            }
            $items = array_slice($items, 0, 30);
        } catch (\Throwable) {
            $items = [];
        }

        $menu = [];
        try {
            $menu = $this->dbal->database()
                ->select()->from($this->table('category'))
                ->where('active', 1)
                ->where('data_type', 'product')
                ->orderBy('thu_tu', 'ASC')
                ->orderBy('name', 'ASC')
                ->fetchAll();
        } catch (\Throwable) {
            $menu = [];
        }

        $cat = null;
        try {
            $rows = $this->dbal->database()
                ->select()->from($this->table('category'))
                ->where('url', 'flashsale')
                ->limit(1)
                ->fetchAll();
            $cat = $rows[0] ?? null;
        } catch (\Throwable) {
            $cat = null;
        }

        return Response::html($this->render('flashsale/index', [
            'items'      => $items,
            'menu'       => $menu,
            'cat'        => $cat,
            'cat_title'  => 'FlashSale',
            'page_title' => 'FlashSale',
            'site_name'  => 'FlashSale',
        ]));
    }

    private function table(string $logical): string
    {
        $override = $this->app->config('database.tables.' . $logical);

        return is_string($override) && $override !== '' ? $override : $logical;
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, array $data): string
    {
        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);
        $site = $this->app->make(\App\Foundation\Site\SiteContext::class)->build();
        $base = array_merge($site, $data);

        return $factory->make('layouts/base', array_merge($base, ['content' => $factory->make($view, $base)->render()]))->render();
    }
}