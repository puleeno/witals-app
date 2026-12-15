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
        $pr = $this->csv((string) ($request->input('pr') ?? ''));
        $sz = $this->csv((string) ($request->input('sz') ?? ''));

        $items = [];
        try {
            $rows = $this->dbal->database()
                ->select()->from('products')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->limit(500)
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'product');
            foreach ($rows as $r) {
                $price = (float) ($r['pricekm'] ?? 0);
                if ($price <= 0) {
                    continue;
                }
                if ($pr !== [] && !$this->matchPrice($price, $pr)) {
                    continue;
                }
                if ($sz !== [] && !$this->matchSize((string) ($r['kichthuoc'] ?? $r['size'] ?? ''), $sz)) {
                    continue;
                }
                $items[] = $r;
            }
            $items = array_slice($items, 0, 30);
        } catch (\Throwable) {
            $items = [];
        }

        $perPage = 12;
        $pages = max(1, (int) ceil(count($items) / $perPage));
        $current = max(1, (int) ($request->input('page') ?? 1));
        if ($current > $pages) {
            $current = $pages;
        }
        $q = [];
        if ($pr !== []) { $q['pr'] = implode(',', $pr); }
        if ($sz !== []) { $q['sz'] = implode(',', $sz); }
        $pager = [
            'current' => $current, 'pages' => $pages, 'perPage' => $perPage,
            'total' => count($items), 'base' => '/flashsale', 'query' => $q,
        ];
        $items = array_slice($items, ($current - 1) * $perPage, $perPage);

        $menu = [];
        try {
            $menu = $this->dbal->database()
                ->select()->from('categories')
                ->where('is_active', 1)
                ->where('data_type', 'product')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->fetchAll();
            $menu = \App\Support\Legacy::mapAll($menu, 'category');
        } catch (\Throwable) {
            $menu = [];
        }

        $cat = null;
        try {
            $rows = $this->dbal->database()
                ->select()->from('categories')
                ->where('url', 'flashsale')
                ->limit(1)
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'category');
            $cat = $rows[0] ?? null;
        } catch (\Throwable) {
            $cat = null;
        }

        return Response::html($this->render('flashsale/index', [
            'items'      => $items,
            'menu'       => $menu,
            'cat'        => $cat,
            'cat_title'  => 'FlashSale',
            'pager'      => $pager,
            'page_title' => 'FlashSale',
            'site_name'  => 'FlashSale',
        ]));
    }

    /** @return array<int, string> */
    private function csv(string $raw): array
    {
        $out = [];
        foreach (explode(',', $raw) as $p) {
            $p = trim($p);
            if ($p !== '' && $p !== '0') {
                $out[] = $p;
            }
        }

        return $out;
    }

    /** @param array<int, string> $pr */
    private function matchPrice(float $price, array $pr): bool
    {
        $ranges = [
            '1' => [0, 100000],
            '2' => [100000, 500000],
            '4' => [500000, 1000000],
            '5' => [1000000, 3000000],
            '7' => [3000000, 5000000],
            '8' => [5000000, INF],
        ];
        foreach ($pr as $k) {
            if (!isset($ranges[$k])) {
                continue;
            }
            [$min, $max] = $ranges[$k];
            if ($price >= $min && $price < $max) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, string> $sz */
    private function matchSize(string $size, array $sz): bool
    {
        $size = mb_strtolower($size);
        if ($size === '') {
            return true;
        }
        $tokens = [
            '7' => ['10cm-20cm', '10-20', '10cm'],
            '5' => ['20cm-50cm', '20-50', '20cm'],
            '4' => ['50cm-100cm', '50-100', '50cm'],
            '2' => ['100cm-200cm', '100-200', '100cm'],
            '1' => ['>200cm', '200cm', '200-', 'trên 200'],
        ];
        foreach ($sz as $k) {
            foreach ($tokens[$k] ?? [] as $t) {
                if (mb_strpos($size, $t) !== false) {
                    return true;
                }
            }
        }

        return false;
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