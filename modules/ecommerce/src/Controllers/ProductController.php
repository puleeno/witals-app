<?php

declare(strict_types=1);

namespace Modules\Ecommerce\Controllers;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class ProductController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
    }

    public function index(Request $request): Response
    {
        $cat = (string) ($request->input('cat') ?? '');
        $pr = $this->csv((string) ($request->input('pr') ?? ''));
        $sz = $this->csv((string) ($request->input('sz') ?? ''));
        $items = [];
        try {
            $db = $this->dbal->database();
            $q = $db->select()->from($this->table('product'))->where('is_active', 1);
            if ($cat !== '' && ctype_digit($cat)) {
                $q = $q->where('category_id', (int) $cat);
            }
            $rows = $q->orderBy('sort_order', 'ASC')->limit(500)->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'product');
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
        } catch (\Throwable) {
            $items = [];
        }

        $pager = $this->makePager($request, count($items), '/san-pham', array_merge(
            $cat !== '' ? ['cat' => $cat] : [],
            $pr !== [] ? ['pr' => implode(',', $pr)] : [],
            $sz !== [] ? ['sz' => implode(',', $sz)] : []
        ));
        $perPage = $pager['perPage'];
        $items = array_slice($items, ($pager['current'] - 1) * $perPage, $perPage);

        $menu = [];
        try {
            $menu = $this->dbal->database()->select()->from($this->table('category'))
                ->where('is_active', 1)
                ->where('data_type', 'product')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->fetchAll();
            $menu = \App\Support\Legacy::mapAll($menu, 'category');
        } catch (\Throwable) {
            $menu = [];
        }

        return Response::html($this->render('product/index', [
            'items'      => $items,
            'menu'       => $menu,
            'cat'        => null,
            'crumbPath'  => $this->crumbPath(null),
            'pager'      => $pager,
            'page_title' => 'Sản phẩm',
        ]));
    }

    public function show(Request $request, string $id): Response
    {
        $item = null;
        $category = null;
        try {
            $db = $this->dbal->database();
            if (ctype_digit($id)) {
                $rows = $db->select()->from($this->table('product'))->where('id', (int) $id)->limit(1)->fetchAll();
                $item = $rows[0] ?? null;
            } else {
                $slug = rawurldecode($id);
                $rows = $db->select()->from($this->table('product'))->where('url', $slug)->limit(1)->fetchAll();
                $item = $rows[0] ?? null;
                if ($item !== null) {
                    $item = \App\Support\Legacy::map($item, 'product');
                }
                if ($item === null) {
                    $crows = $db->select()->from($this->table('category'))->where('url', $slug)->limit(1)->fetchAll();
                    if ($crows === []) {
                        $crows = $db->select()->from($this->table('category'))->where('url', rtrim($slug, '/') . '/')->limit(1)->fetchAll();
                    }
                    if ($crows === []) {
                        $crows = $db->select()->from($this->table('category'))->where('url', rtrim($slug, '/'))->limit(1)->fetchAll();
                    }
                    $crows = \App\Support\Legacy::mapAll($crows, 'category');
                    $category = $crows[0] ?? null;
                }
            }
            if ($item !== null && ctype_digit($id)) {
                $item = \App\Support\Legacy::map($item, 'product');
            }
        } catch (\Throwable) {
            $item = null;
        }

        if ($item !== null && $category === null) {
            try {
                $db = $this->dbal->database();
                $rows = $db->select()->from($this->table('category'))
                    ->where('id', (int) ($item['id_category'] ?? 0))->limit(1)->fetchAll();
                $rows = \App\Support\Legacy::mapAll($rows, 'category');
                $category = $rows[0] ?? null;
            } catch (\Throwable) {
                $category = null;
            }
        }

        if ($category !== null) {
            $pr = $this->csv((string) ($request->input('pr') ?? ''));
            $sz = $this->csv((string) ($request->input('sz') ?? ''));
            $items = [];
            $menu = [];
            try {
                $db = $this->dbal->database();
                $rows = $db->select()->from($this->table('product'))
                    ->where('is_active', 1)
                    ->where('category_id', (int) ($category['id_category'] ?? 0))
                    ->orderBy('sort_order', 'ASC')
                    ->limit(500)
                    ->fetchAll();
                $rows = \App\Support\Legacy::mapAll($rows, 'product');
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
                $menu = $db->select()->from($this->table('category'))
                    ->where('is_active', 1)
                    ->where('data_type', 'product')
                    ->orderBy('sort_order', 'ASC')
                    ->orderBy('name', 'ASC')
                    ->fetchAll();
                $menu = \App\Support\Legacy::mapAll($menu, 'category');
            } catch (\Throwable) {
                $items = [];
            }

            $base = '/san-pham/' . rawurlencode($id);
            $q = [];
            if ($pr !== []) { $q['pr'] = implode(',', $pr); }
            if ($sz !== []) { $q['sz'] = implode(',', $sz); }
            $pager = $this->makePager($request, count($items), $base, $q);
            $perPage = $pager['perPage'];
            $items = array_slice($items, ($pager['current'] - 1) * $perPage, $perPage);

            return Response::html($this->render('product/index', [
                'items'      => $items,
                'menu'       => $menu,
                'cat'        => $category,
                'crumbPath'  => $this->crumbPath($category),
                'cat_title'  => (string) ($category['name'] ?? ''),
                'pager'      => $pager,
                'page_title' => (string) ($category['name'] ?? 'Danh mục'),
            ]));
        }

        if ($item === null) {
            return Response::html($this->render('product/index', [
                'items' => ['product_item' => []], 'page_title' => 'Không tìm thấy sản phẩm',
            ]), 404);
        }

        $url = (string) ($item['url'] ?? '');
        $priceNum = (int) preg_replace('/\D/', '', (string) ($item['price'] ?? '0'));
        $priceRaw = (float) ($item['price'] ?? 0);
        $pricekmRaw = (float) ($item['pricekm'] ?? 0);
        $priceFmt = $priceRaw > 0 ? number_format($priceRaw) . ' đ' : (string) ($item['price'] ?? 'Liên hệ');
        $pricekmFmt = $pricekmRaw > 0 ? number_format($pricekmRaw) . ' đ' : '';
        $other = [];
        try {
            $rows = $this->dbal->database()
                ->select()->from($this->table('product'))
                ->where('is_active', 1)
                ->limit(8)
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'product');
            foreach ($rows as $r) {
                if ((string) ($r['url'] ?? '') === $url) {
                    continue;
                }
                $other[] = [
                    'name'        => $r['name'] ?? '',
                    'image'       => $r['image'] ?? '',
                    'price'       => (float)($r['price'] ?? 0) > 0 ? number_format((float)$r['price']) . ' đ' : (string)($r['price'] ?? ''),
                    'pricekm'     => (float)($r['pricekm'] ?? 0) > 0 ? number_format((float)$r['pricekm']) . ' đ' : '',
                    'link_detail' => $this->productBase() . '/' . (string) ($r['url'] ?? ''),
                    'link_cart'   => $this->addcartBase() . '/' . (string) ($r['url'] ?? ''),
                ];
            }
        } catch (\Throwable) {
            $other = [];
        }

        return Response::html($this->render('product/show', array_merge($item, [
            'item'         => $item,
            'name'         => $item['name'] ?? '',
            'image'        => $item['image'] ?? '',
            'ma'           => $item['ma'] ?? '',
            'hangsx'       => $item['hangsx'] ?? 'Xanhvina',
            'price'        => $priceFmt,
            'pricekm'      => $pricekmFmt,
            'price_number' => $priceNum,
            'content'      => $item['content'] ?? '',
            'linkcart'     => $this->addcartBase() . '/' . $url,
            'cat_link'     => $this->productBase() . '/' . $url,
            'idcat'        => (int) ($item['id_category'] ?? 0),
            'crumbPath'    => $this->crumbPath($category),
            'items'        => [
                'slider_image'   => [],
                'other_products' => $other,
                'attr111'        => [],
                'phienban'       => [],
                'faq_item'       => [],
            ],
            'page_title'   => (string) ($item['name'] ?? ''),
        ])));
    }

    private function productBase(): string
    {
        return $this->path('products', '/san-pham');
    }

    /**
     * Breadcrumb category chain (như Get_Main_Cat_Name_path legacy).
     * Trả về HTML: <a href="/san-pham/">Sản phẩm</a> <i ...></i> <a ...>...</a>
     */
    private function crumbPath(?array $category): string
    {
        $db = $this->dbal->database();
        $base = $this->productBase();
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
                $rows = $db->select()->from($this->table('category'))
                    ->where('id', $pid)->limit(1)->fetchAll();
                $rows = \App\Support\Legacy::mapAll($rows, 'category');
                $cur = $rows[0] ?? null;
            } catch (\Throwable) {
                break;
            }
        }
        $chain = array_reverse($chain);
        if ($chain === []) {
            return '<a href="' . $base . '/">Sản phẩm</a>';
        }
        $sep = ' <i class="fa fa-angle-right"></i> ';
        $parts = [];
        foreach ($chain as $c) {
            $href = '/' . ltrim($c['url'], '/');
            if ($href === '/') {
                $href = $base . '/';
            }
            $parts[] = '<a href="' . htmlspecialchars($href, ENT_QUOTES) . '">' . htmlspecialchars($c['name'], ENT_QUOTES) . '</a>';
        }
        return implode($sep, $parts);
    }

    private function addcartBase(): string
    {
        return $this->path('addcart', '/addcart');
    }

    private function path(string $key, string $default): string
    {
        $file = dirname(__DIR__, 2) . '/module.json';
        if (is_file($file)) {
            $meta = json_decode((string) file_get_contents($file), true);
            $p = $meta['config']['paths'][$key] ?? null;
            if (is_string($p) && $p !== '') {
                return '/' . trim($p, '/');
            }
        }

        return $default;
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
        if ($price <= 0) {
            return false;
        }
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

    /**
     * @param array<string, mixed> $query
     * @return array{current:int,pages:int,perPage:int,total:int,base:string,query:array}
     */
    private function makePager(Request $request, int $total, string $base, array $query = []): array
    {
        $perPage = 12;
        $pages = max(1, (int) ceil($total / $perPage));
        $current = max(1, (int) ($request->input('page') ?? 1));
        if ($current > $pages) {
            $current = $pages;
        }

        return [
            'current' => $current,
            'pages'   => $pages,
            'perPage' => $perPage,
            'total'   => $total,
            'base'    => $base,
            'query'   => $query,
        ];
    }

    private function table(string $logical): string
    {
        // Tên bảng legacy → tên bảng mới (categories, products)
        $logical = match ($logical) {
            'product'  => 'products',
            'category' => 'categories',
            default    => $logical,
        };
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