<?php

declare(strict_types=1);

namespace App\Foundation\Context;

use Cycle\Database\DatabaseProviderInterface;

/**
 * Resolves the current request path into a layered RenderContext.
 *
 * Layers follow a hierarchy similar to WordPress pages:
 *   ancestors -> category -> object (content / product)
 * Every layer also carries the edit target of its object type.
 */
final class RenderContextResolver
{
    /** @var array<string, array{0: string, 1: string}> content type => [label, module url] */
    private const CONTENT_TYPES = [
        'news'    => ['Tin tức', '/dashboard/news'],
        'page'    => ['Trang tĩnh', '/dashboard/static-pages'],
        'post'    => ['Bài viết', '/dashboard/content'],
        'service' => ['Dịch vụ', '/dashboard/content'],
    ];

    public function __construct(private readonly DatabaseProviderInterface $dbal)
    {
    }

    public function resolve(?string $path = null): RenderContext
    {
        $path = $path ?? (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
        $path = trim((string) preg_replace('#/+#', '/', $path), '/');

        if ($path === '') {
            return new RenderContext('/', [
                new RenderContextLayer('home', null, 'Trang chủ', '/dashboard', 'Cài đặt site', '/dashboard/settings'),
            ]);
        }

        $segments = explode('/', $path);
        $leaf = end($segments);

        // 1. Content by full path or by leaf slug.
        $content = $this->first('content', [['url', $path]], ['id', 'type', 'title', 'url', 'category_id']);
        if ($content === null && $leaf !== $path) {
            $content = $this->first('content', [['url', $leaf]], ['id', 'type', 'title', 'url', 'category_id']);
        }
        if ($content !== null) {
            $layers = $this->categoryChain((int) ($content['category_id'] ?? 0));
            $type = (string) ($content['type'] ?? 'post');
            [$typeLabel, $typeUrl] = self::CONTENT_TYPES[$type] ?? ['Nội dung', '/dashboard/content'];
            $layers[] = new RenderContextLayer(
                kind: 'content',
                id: (int) $content['id'],
                label: (string) ($content['title'] ?? 'nội dung'),
                editUrl: '/dashboard/content/' . (int) $content['id'] . '/edit',
                typeLabel: $typeLabel,
                typeEditUrl: $typeUrl,
                meta: ['type' => $type],
            );

            return new RenderContext('/' . $path, $layers);
        }

        // 2. Product by leaf slug (stored url column is the slug).
        $product = $this->first('products', [['url', $leaf]], ['id', 'title', 'url', 'category_id']);
        if ($product !== null) {
            $layers = $this->categoryChain((int) ($product['category_id'] ?? 0));
            $layers[] = new RenderContextLayer(
                kind: 'product',
                id: (int) $product['id'],
                label: (string) ($product['title'] ?? 'sản phẩm'),
                editUrl: '/dashboard/ecommerce/' . (int) $product['id'] . '/edit',
                typeLabel: 'Sản phẩm',
                typeEditUrl: '/dashboard/ecommerce',
            );

            return new RenderContext('/' . $path, $layers);
        }

        // 3. Category by stored url (with or without trailing slash).
        $cat = $this->first('categories', [['url', '/' . $path . '/']]);
        if ($cat === null) {
            $cat = $this->first('categories', [['url', '/' . $path]]);
        }
        if ($cat !== null) {
            return new RenderContext('/' . $path, $this->categoryChain((int) $cat['id']));
        }

        // 4. Named content-listing / utility routes that have no owned row.
        if ($path === 'tin-tuc') {
            return new RenderContext('/' . $path, [
                $this->homeLayer(),
                new RenderContextLayer('news_listing', null, 'Tin tức', '', 'Tin tức', '/dashboard/news'),
            ]);
        }
        if ($path === 'tim-kiem') {
            return new RenderContext('/' . $path, [
                $this->homeLayer(),
                new RenderContextLayer('search', null, 'Tìm kiếm', '', 'Tìm kiếm', ''),
            ]);
        }

        // 5. Unknown URL still renders under the root site context.
        return new RenderContext('/' . $path, [$this->homeLayer()]);
    }

    private function homeLayer(): RenderContextLayer
    {
        return new RenderContextLayer('home', null, 'Trang chủ', '/dashboard', 'Cài đặt site', '/dashboard/settings');
    }

    /**
     * Root-first chain of category layers for the given category id.
     *
     * @return array<int, RenderContextLayer>
     */
    private function categoryChain(int $catId): array
    {
        if ($catId <= 0) {
            return [];
        }

        $chain = [];
        $guard = 0;
        $id = $catId;
        while ($id > 0 && $guard++ < 20) {
            $row = $this->first('categories', [['id', $id]], ['id', 'name', 'parent_id']);
            if ($row === null || isset($chain[$id])) {
                break;
            }
            $chain[$id] = $row;
            $id = (int) ($row['parent_id'] ?? 0);
        }

        $layers = [];
        foreach (array_reverse($chain, true) as $id => $row) {
            $layers[] = new RenderContextLayer(
                kind: 'category',
                id: (int) $id,
                label: (string) ($row['name'] ?? 'danh mục'),
                editUrl: '/dashboard/category/' . (int) $id . '/edit',
                typeLabel: 'Danh mục',
                typeEditUrl: '/dashboard/category',
            );
        }

        return $layers;
    }

    /**
     * First row matching all column conditions, or null.
     *
     * @param array<int, array{0: string, 1: mixed}> $wheres
     * @param array<int, string> $columns
     * @return array<string, mixed>|null
     */
    private function first(string $table, array $wheres, array $columns = []): ?array
    {
        try {
            $query = $this->dbal->database()->select()->from($table);
            foreach ($wheres as [$column, $value]) {
                $query = $query->where($column, $value);
            }
            $rows = $query->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }
}