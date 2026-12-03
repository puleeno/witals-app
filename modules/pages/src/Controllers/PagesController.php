<?php

declare(strict_types=1);

namespace Modules\Pages\Controllers;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Modules\StaticPages\Repositories\StaticPagesRepository;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * PagesController — catch-all cho category pages (daily/article/service/info...).
 * Route fallback: GET /{alias}
 */
class PagesController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
        private readonly StaticPagesRepository $staticPages,
    ) {
    }

    public function show(Request $request, string $alias): Response
    {
        $alias = trim($alias, '/');
        if ($alias === '') {
            return $this->notFound();
        }

        $cat = $this->findCategory($alias);
        if (!$cat) {
            return $this->notFound();
        }

        $type = (string) ($cat['data_type'] ?? '');
        $idc = (int) ($cat['id_category'] ?? 0);

        switch ($type) {
            case 'info':
                return $this->renderInfo($cat, $idc);
            case 'daily':
                return $this->renderDaily($cat);
            case 'article':
                return $this->renderArticle($cat, $idc);
            case 'service':
                return $this->renderService($cat, $idc);
            case 'product':
                return $this->renderProductCategory($cat, $request);
            case 'news':
                // Đã có route riêng; nếu tới đây thì alias không khớp route Witals.
                return $this->notFound();
            default:
                return $this->renderGeneric($cat);
        }
    }

    /** @return array<string, mixed>|null */
    private function findCategory(string $alias): ?array
    {
        $url = '/' . trim($alias, '/') . '/';
        try {
            $rows = $this->dbal->database()->select()->from('category')
                ->where('url', $url)->where('active', 1)->limit(1)->fetchAll();
            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, mixed> $cat */
    private function renderInfo(array $cat, int $idc): Response
    {
        $info = $this->staticPages->resolveInfo($idc);
        $others = $info ? $this->staticPages->otherArticles($idc, (int) $info['id_info']) : [];

        return Response::html($this->render('static-pages/show', [
            'cat'    => $cat,
            'info'   => $info,
            'others' => $others,
        ]));
    }

    /** @param array<string, mixed> $cat */
    private function renderDaily(array $cat): Response
    {
        return Response::html($this->render('pages/daily', [
            'cat'        => $cat,
            'page_title' => (string) ($cat['name'] ?? 'Điểm bán'),
        ]));
    }

    /** @param array<string, mixed> $cat */
    private function renderArticle(array $cat, int $idc): Response
    {
        $children = $this->children($idc);
        return Response::html($this->render('pages/article', [
            'cat'        => $cat,
            'children'   => $children,
            'page_title' => (string) ($cat['name'] ?? 'Bài viết'),
        ]));
    }

    /** @param array<string, mixed> $cat */
    private function renderService(array $cat, int $idc): Response
    {
        $children = $this->children($idc);
        return Response::html($this->render('pages/service', [
            'cat'        => $cat,
            'children'   => $children,
            'page_title' => (string) ($cat['name'] ?? 'Dịch vụ'),
        ]));
    }

    /** @param array<string, mixed> $cat */
    private function renderGeneric(array $cat): Response
    {
        return Response::html($this->render('pages/generic', [
            'cat'        => $cat,
            'page_title' => (string) ($cat['name'] ?? ''),
        ]));
    }

    private function renderProductCategory(array $cat, Request $request): Response
    {
        $pr = $this->csv((string) ($request->input('pr') ?? ''));
        $sz = $this->csv((string) ($request->input('sz') ?? ''));
        $items = [];
        $menu = [];
        try {
            $db = $this->dbal->database();
            $rows = $db->select()->from('product')
                ->where('active', 1)
                ->where('id_category', (int) ($cat['id_category'] ?? 0))
                ->orderBy('thu_tu', 'ASC')
                ->limit(500)
                ->fetchAll();
            foreach ($rows as $r) {
                $pricekm = (float) ($r['pricekm'] ?? 0);
                $price = $pricekm > 0 ? $pricekm : (float) ($r['price'] ?? 0);
                if ($pr !== [] && !$this->matchPrice($price, $pr)) {
                    continue;
                }
                if ($sz !== [] && !$this->matchSize((string) ($r['kichthuoc'] ?? $r['size'] ?? ''), $sz)) {
                    continue;
                }
                $items[] = $r;
            }
            $items = array_slice($items, 0, 30);
            $menu = $db->select()->from('category')
                ->where('active', 1)->where('data_type', 'product')
                ->orderBy('thu_tu', 'ASC')->orderBy('name', 'ASC')->fetchAll();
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
            'total' => count($items), 'base' => '/' . trim((string) ($cat['url'] ?? ''), '/'), 'query' => $q,
        ];
        $items = array_slice($items, ($current - 1) * $perPage, $perPage);

        return Response::html($this->render('product/index', [
            'items'      => $items,
            'menu'       => $menu,
            'cat'        => $cat,
            'crumbPath'  => $this->crumbPath($cat),
            'cat_title'  => (string) ($cat['name'] ?? ''),
            'pager'      => $pager,
            'page_title' => (string) ($cat['name'] ?? 'Danh mục'),
        ]));
    }

    /**
     * Breadcrumb category chain (như Get_Main_Cat_Name_path legacy).
     */
    private function crumbPath(?array $category): string
    {
        $db = $this->dbal->database();
        $chain = [];
        $seen = [];
        $cur = $category;
        while ($cur !== null && isset($cur['id_category'])) {
            $id = (int) $cur['id_category'];
            if ($id <= 0 || isset($seen[$id])) {
                break;
            }
            $seen[$id] = true;
            $url = (string) ($cur['url'] ?? '');
            $name = strip_tags((string) ($cur['name'] ?? ''));
            $chain[] = ['url' => $url, 'name' => $name];
            $pid = (int) ($cur['parentid'] ?? 0);
            if ($pid <= 0) {
                break;
            }
            try {
                $rows = $db->select()->from('category')
                    ->where('id_category', $pid)->limit(1)->fetchAll();
                $cur = $rows[0] ?? null;
            } catch (\Throwable) {
                break;
            }
        }
        $chain = array_reverse($chain);
        if ($chain === []) {
            return '<a href="/san-pham/">Sản phẩm</a>';
        }
        $sep = ' <i class="fa fa-angle-right"></i> ';
        $parts = [];
        foreach ($chain as $c) {
            $href = '/' . ltrim($c['url'], '/');
            $parts[] = '<a href="' . htmlspecialchars($href, ENT_QUOTES) . '">' . htmlspecialchars($c['name'], ENT_QUOTES) . '</a>';
        }
        return implode($sep, $parts);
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

    private function matchPrice(float $price, array $pr): bool
    {
        if ($price <= 0) {
            return false;
        }
        $ranges = [
            '1' => [0, 100000], '2' => [100000, 500000], '4' => [500000, 1000000],
            '5' => [1000000, 3000000], '7' => [3000000, 5000000], '8' => [5000000, INF],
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

    private function matchSize(string $size, array $sz): bool
    {
        $size = mb_strtolower($size);
        if ($size === '') {
            return true;
        }
        $tokens = [
            '7' => ['10cm-20cm', '10-20', '10cm'], '5' => ['20cm-50cm', '20-50', '20cm'],
            '4' => ['50cm-100cm', '50-100', '50cm'], '2' => ['100cm-200cm', '100-200', '100cm'],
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

    /** @return array<int, array<string, mixed>> */
    private function children(int $idc): array
    {
        try {
            return $this->dbal->database()->select()->from('category')
                ->where('parentid', $idc)->where('active', 1)
                ->orderBy('thu_tu')->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fallback cho mọi path không khớp route nào (multi-segment) → 404.
     */
    public function fallback(Request $request): Response
    {
        return $this->notFound();
    }

    private function notFound(): Response
    {
        return Response::html($this->render('notfound/index', [
            'page_title' => '404',
        ]), 404);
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