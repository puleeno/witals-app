<?php

declare(strict_types=1);

namespace Modules\Home\Sections;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Contracts\View\Factory as ViewFactory;

/**
 * Trang chủ dạng block (module.json config.sections[].blocks):
 *   - kind=product : khối flashsale-wrapper, 8 sản phẩm theo subtree ∪ groupcat,
 *     sắp xếp thu_tu DESC (đúng trang listing), markup byte-exact từ live.
 *   - kind=service : khối servicehome-wrapper, dịch vụ mới nhất (ngay_dang DESC).
 *   - kind=artifact : khối legacy không điền dữ liệu + khối menufooter comment
 *     (live vẫn render nguyên các byte này).
 * Mỗi loại có view Stempler riêng: home/blocks/{style,product,service,artifact}.
 */
class HomeblocksSection implements SectionInterface
{
    public function __construct(private readonly Application $app)
    {
    }

    public function getType(): string
    {
        return 'homeblocks';
    }

    /** @param array<string, mixed> $data @param array<string, mixed> $context */
    public function render(array $data, array $context): string
    {
        $db = $this->app->make(DatabaseProviderInterface::class)->database();
        $factory = $this->app->make(ViewFactory::class);
        $index = $this->categoryIndex($db);
        $limit = $this->productHomeLimit($db);

        // Tag-only view không phát newline cuối => tự nối "\n" vào chuỗi html.
        $out = $factory->make('home/blocks/style', $context)->render();

        foreach (($data['blocks'] ?? []) as $spec) {
            if (!\is_array($spec)) {
                continue;
            }
            $kind = (string) ($spec['kind'] ?? '');

            if ($kind === 'product') {
                $rows = $this->productRows($db, (int) ($spec['cat'] ?? 0), $limit, $index);
                $out .= $factory->make('home/blocks/product', [
                    'url'       => (string) ($spec['url'] ?? ''),
                    'label'     => (string) ($spec['label'] ?? ''),
                    'icon'      => (string) ($spec['icon'] ?? ''),
                    'cardsHtml' => $this->productCards($rows, $index) . "\n",
                ])->render();
            } elseif ($kind === 'service') {
                // Live có một dòng trống riêng giữa khối sản phẩm cuối và khối dịch vụ.
                $out .= "\n";
                $rows = $this->serviceRows($db, (int) ($spec['cat'] ?? 0));
                $out .= $factory->make('home/blocks/service', [
                    'url'        => (string) ($spec['url'] ?? ''),
                    'label'      => (string) ($spec['label'] ?? ''),
                    'slidesHtml' => $this->serviceSlides($rows, $index) . "\n",
                ])->render();
            } elseif ($kind === 'artifact') {
                $out .= $factory->make('home/blocks/artifact', $context)->render();
            }
        }

        return $out;
    }

    /**
     * Sản phẩm block trang chủ: subtree(idc) ∪ groupcat — cùng truy vấn trang
     * listing, sắp thu_tu DESC, name ASC, giới hạn settingshow.producthome (8).
     *
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     * @return array<int, array<string, mixed>>
     */
    private function productRows(\Cycle\Database\Database $db, int $idc, int $limit, array $index): array
    {
        try {
            $sub = $this->subtreeIds($idc, $index);

            $rows = $db->select()->from('products')
                ->where('category_id', 'IN', $sub)
                ->orWhere('group_category_ids', 'LIKE', '%:' . $idc . ':%')
                ->wrapWhere()
                ->where('is_active', 1)
                ->orderBy('sort_order', 'DESC')
                ->orderBy('title', 'ASC')
                ->limit($limit)
                ->fetchAll();

            return \App\Support\Legacy::mapAll($rows, 'product');
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Dịch vụ block trang chủ: dịch vụ mới đăng trước (live: 4 bản).
     *
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     * @return array<int, array<string, mixed>>
     */
    private function serviceRows(\Cycle\Database\Database $db, int $idc, int $limit = 4): array
    {
        try {
            $sub = $this->subtreeIds($idc, $this->categoryIndex($db));

            $rows = $db->select()->from('content')
                ->where('type', 'service')
                ->where('category_id', 'IN', $sub)
                ->where('is_active', 1)
                ->orderBy('published_at', 'DESC')
                ->limit($limit)
                ->fetchAll();

            return \App\Support\Legacy::mapAll($rows, 'content');
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * HTML các thẻ sản phẩm home (cell-1-4) — byte-exact theo live.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     */
    private function productCards(array $rows, array $index): string
    {
        $cells = [];
        foreach ($rows as $r) {
            $url   = (string) ($r['url'] ?? '');
            $name  = (string) ($r['name'] ?? '');
            $intro = $this->homeIntro((string) ($r['intro'] ?? ''));
            $price   = (string) ($r['price'] ?? '');
            $pricekm = (string) ($r['pricekm'] ?? '');
            $pcid  = (int) ($r['id_category'] ?? 0);
            $href  = (string) ($index['byId'][$pcid]['url'] ?? '') . $url;
            $thumb = $this->thumbUrl((string) ($r['image'] ?? ''), 384);

            $priceN   = \ctype_digit($price) ? (int) $price : 0;
            $pricekmN = \ctype_digit($pricekm) ? (int) $pricekm : 0;

            $old = $pricekmN > 0 ? (($priceN > 0 ? $this->money($priceN) : '') . ' đ') : '';
            if ($pricekmN > 0) {
                $cur = $this->money($pricekmN) . ' đ';
            } elseif ($priceN > 0) {
                $cur = $this->money($priceN) . ' đ';
            } else {
                $cur = \ctype_digit(\str_replace(['.', '-'], '', $price)) ? '' : $price;
            }

            $sale = '';
            if ($priceN > 0 && $pricekmN > 0) {
                $pct = (int) (($priceN - $pricekmN) / $priceN * 100);
                if ($pct > 0) {
                    $sale = '                    <div class="home-product-item__sale-off">' . "\n"
                        . '                        <span class="home-product-item__sale-off-percent">-' . $pct . '%</span>' . "\n"
                        . '                        <span class="home-product-item__sale-off-label">GIẢM</span>' . "\n"
                        . '                    </div>' . "\n";
                }
            }

            $cells[] =
                '<div class="cell-1-4 tab-cell-1-2">' . "\n\n"
                . '                <div class="producthome-item">' . "\n"
                . '                    <div class="img-hv">' . "\n"
                . '                        <a href="' . $href . '" class="img-shine">' . "\n"
                . '                            <img src="' . $thumb . '" alt="' . $name . '" width="100%" >' . "\n"
                . '                        </a>' . "\n"
                . '                        <a class="addcart" href="/addcart/' . $url . '" title="Thêm vào giỏ hàng"><i' . "\n"
                . '                                class="fas fa-cart-plus"></i></a>' . "\n"
                . '                    </div>' . "\n\n\n"
                . '                    <div class="producthot-box">' . "\n"
                . '                        <h3>' . "\n"
                . '                            <a href="' . $href . '" class="producthot-item__name text-line-2">' . "\n"
                . '                                ' . $name . "\n"
                . '                            </a>' . "\n"
                . '                        </h3>' . "\n"
                . '                        <!--   <div class="producthot-item__intro text-line-2">' . $intro . ' </div>-->' . "\n"
                . '                        <div class="c10"> </div>' . "\n"
                . '                        <div class="producthot__price">' . "\n"
                . '                            <span class="producthot__price-old">' . $old . ' <span' . "\n"
                . '                                    style="margin-right: 5px;"></span></span>' . "\n"
                . '                            <span class="producthot__price-current">' . $cur . '</span>' . "\n"
                . '                        </div>' . "\n\n\n"
                . '                    </div>' . "\n\n"
                . '                    <div class="c10"></div>' . "\n"
                . $sale
                . '                </div>' . "\n\n"
                . '            </div>';
        }

        // 3 ô trống padding cuối mỗi khối (live luôn có đủ 11 cell).
        $cells[] = '<div class="cell-1-4 tab-cell-1-2"></div>';
        $cells[] = '<div class="cell-1-4 tab-cell-1-2"></div>';
        $cells[] = '<div class="cell-1-4 tab-cell-1-2"></div>';

        // Thẻ cuối → ô trống đầu: hai newline (live); ô trống → ô trống: một newline.
        $real = \array_slice($cells, 0, -3);
        $empty = \array_slice($cells, -3);

        return \implode("\n            ", $real)
            . "\n\n            " . \implode("\n            ", $empty);
    }

    /**
     * HTML các slide dịch vụ (service-item) — byte-exact theo live.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     */
    private function serviceSlides(array $rows, array $index): string
    {
        $slides = [];
        foreach ($rows as $r) {
            $url  = (string) ($r['url'] ?? '');
            $name = (string) ($r['name'] ?? '');
            $pcid = (int) ($r['id_category'] ?? 0);
            $href = (string) ($index['byId'][$pcid]['url'] ?? '') . $url;
            $thumb = $this->thumbUrl((string) ($r['image'] ?? ''), 360);
            $text = $this->serviceText((string) ($r['content'] ?? ''));

            $slides[] =
                '<div class="swiper-slide">' . "\n"
                . '                <div class="service-item">' . "\n"
                . '                    <a href="' . $href . '" class="">' . "\n"
                . '                        <img src="' . $thumb . '" width="100%" alt="' . $name . '">' . "\n"
                . '                    </a>' . "\n"
                . '                    <div class="service-item__content">' . "\n"
                . '                        <h3 class="service-item__name">' . "\n"
                . '                            <a href="' . $href . '" class="text-line-2">' . "\n"
                . '                                ' . $name . "\n"
                . '                            </a>' . "\n"
                . '                        </h3>' . "\n\n"
                . '                        <div class="text-line-3">' . "\n"
                . '                            ' . $text . "\n"
                . '                        </div>' . "\n"
                . '                    </div>' . "\n"
                . '                </div>' . "\n"
                . '            </div>';
        }

        return \implode("\n            ", $slides);
    }

    /**
     * Comment intro thẻ sản phẩm trang chủ: bỏ khoảng trắng đầu, giữ tối đa
     * 31 token (tách bằng ' ', mọi byte gốc trong token giữ nguyên), quá dài
     * thì cắt sau token 31 và thêm '&nbsp;...' — khớp byte live 40/40.
     */
    private function homeIntro(string $intro): string
    {
        $t = \trim($intro, " \n\t");
        $parts = \explode(' ', $t);
        if (\count($parts) > 31) {
            $cut = 0;
            for ($i = 0; $i < 31; $i++) {
                $cut += \strlen($parts[$i]) + 1;
            }

            return \substr($t, 0, $cut - 1) . '&nbsp;...';
        }

        return $t;
    }

    /**
     * text-line-3 khối dịch vụ: strip_tags(intro-detail), giữ 31 từ đầu (mất
     * dấu phân cách giữa các từ giữ nguyên), quá dài thì thêm '&nbsp;...',
     * rồi htmlentities (không mã hóa lại entity có sẵn) — khớp byte live.
     */
    private function serviceText(string $content): string
    {
        $t = \strip_tags($content);
        $t = \ltrim($t, " \n\t");
        $t = \rtrim($t, " \n\t");

        $parts = \explode(' ', $t);
        if (\count($parts) > 31) {
            $t = \implode(' ', \array_slice($parts, 0, 31)) . '&nbsp;...';
        }

        return \htmlentities($t, \ENT_NOQUOTES, 'UTF-8', false);
    }

    /** Ảnh thumbnail theo tên cropimage legacy: /temp/{dir}_{stem}_cr_{N}x{N}.{ext}. */
    private function thumbUrl(string $image, int $size): string
    {
        $src  = \str_replace('//', '/', \rawurldecode($image));
        $pos  = \strrpos($src, '/');
        $dir  = $pos === false ? '' : \substr($src, 0, $pos);
        $base = $pos === false ? $src : \substr($src, $pos + 1);
        $dot  = \strrpos($base, '.');
        $ext  = $dot === false ? '' : \substr($base, $dot + 1);
        $stem = $dot === false ? $base : \substr($base, 0, $dot);

        return '/temp/' . \str_replace('/', '-', $dir) . '_' . $stem . '_cr_' . $size . 'x' . $size . '.' . $ext;
    }

    /** Số nguyên → '1,550,000'. */
    private function money(int $n): string
    {
        return \number_format($n);
    }

    /** settingshow.producthome (settings key `site_options`) — số thẻ mỗi khối (live: 8). */
    private function productHomeLimit(\Cycle\Database\Database $db): int
    {
        try {
            $row = $db->select()->from('settings')->where('name', 'site_options')->limit(1)->fetch();
            $cfg = \json_decode((string) ($row['value'] ?? ''), true);
            $n = (int) ($cfg['producthome'] ?? 0);

            return $n > 0 ? $n : 8;
        } catch (\Throwable) {
            return 8;
        }
    }

    /**
     * Đọc toàn bộ category → ['byId' => [id => row], 'children' => [parentId => [id..]]].
     *
     * @return array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>}
     */
    private function categoryIndex(\Cycle\Database\Database $db): array
    {
        $byId = [];
        $children = [];
        try {
            $rows = $db->select()->from('categories')->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'category');
            foreach ($rows as $r) {
                $id = (int) $r['id_category'];
                $byId[$id] = $r;
                $children[(int) $r['parentid']][] = $id;
            }
        } catch (\Throwable) {
        }

        return ['byId' => $byId, 'children' => $children];
    }

    /**
     * Con cháu (subtree) của danh mục — đúng listSubCat legacy.
     *
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     * @return array<int, int>
     */
    private function subtreeIds(int $idc, array $index): array
    {
        $out = [$idc];
        $stack = [$idc];
        while ($stack !== []) {
            $c = \array_pop($stack);
            foreach ($index['children'][$c] ?? [] as $ch) {
                if (!\in_array($ch, $out, true)) {
                    $out[] = $ch;
                    $stack[] = $ch;
                }
            }
        }

        return $out;
    }
}
