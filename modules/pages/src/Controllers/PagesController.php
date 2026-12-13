<?php

declare(strict_types=1);

namespace Modules\Pages\Controllers;

use App\Foundation\Application;
use App\Foundation\Site\SiteContext;
use Cycle\Database\DatabaseProviderInterface;
use Modules\Pages\Support\NewsLister;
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

        return $this->dispatch($cat, $request, 1);
    }

    /** Route /{alias}/page-{page}[ /] — trang N của danh mục (listing). */
    public function showPage(Request $request, string $alias, string $page): Response
    {
        $alias = trim($alias, '/');
        if ($alias === '') {
            return $this->notFound();
        }

        $cat = $this->findCategory($alias);
        if (!$cat) {
            return $this->notFound();
        }

        return $this->dispatch($cat, $request, \max(1, (int) $page));
    }

    /**
     * Route /{cat}/{slug} — chi tiết sản phẩm. Live: chỉ /{cat}/{slug}.html
     * đúng DANH MỤC mới 200 (sai danh mục/ext/trailing slash → 404).
     */
    public function showDetail(Request $request, string $cat, string $slug): Response
    {
        $catRow = $this->findCategory(trim($cat, '/'));
        if ($catRow === null) {
            return $this->notFound();
        }

        $slug = trim($slug, '/');
        try {
            $rows = $this->dbal->database()->select()->from('products')
                ->where('url', $slug)
                ->where('category_id', (int) ($catRow['id_category'] ?? 0))
                ->where('is_active', 1)
                ->limit(1)
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'product');
        } catch (\Throwable) {
            $rows = [];
        }
        if ($rows === []) {
            // TODO(news): cùng route, dispatch theo data_type — tạm 404.
            return $this->notFound();
        }

        return $this->renderProductDetail($catRow, $rows[0]);
    }

    /** @param array<string, mixed> $cat @param array<string, mixed> $p */
    private function renderProductDetail(array $cat, array $p): Response
    {
        $idc = (int) $cat['id_category'];
        $name = (string) $p['name'];
        $purl = (string) $p['url'];
        $catUrl = (string) $cat['url'];

        // ---- gallery: media (top srcs từ mirror), ORDER BY sort_order ----
        $slides = [];
        $thumbs = [];
        try {
            $g = $this->dbal->database()->select()->from('media')
                ->where('entity_type', 'product')
                ->where('entity_id', (int) ($p['id_product'] ?? 0))
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->fetchAll();
            $g = \App\Support\Legacy::mapAll($g, 'sys_image');
            foreach ($g as $row) {
                $src = (string) ($row['image'] ?? '');
                if ($src === '') {
                    continue;
                }
                $alt = ' alt="' . $name . '" title="' . $name . '"';
                $slides[] = '                        <div class="swiper-slide"><img  src="' . $src . '"' . $alt . ' width="100%" /></div>';
                $thumbs[] = '                        <div class="swiper-slide"><img  src="' . $this->thumb144($src) . '"' . $alt . ' width="100%" /></div>';
            }
        } catch (\Throwable) {
        }
        // Stempler nuốt newline sau expr cuối dòng => tự nối "\n" vào cuối.
        $galleryTop = $slides !== [] ? "\n" . implode("\n", $slides) . "\n" : '';
        $galleryThumbs = $thumbs !== [] ? "\n" . implode("\n", $thumbs) . "\n" : '';

        // ---- size chips (product_ver JSON) ----
        $chips = [];
        $ver = \json_decode((string) ($p['product_ver'] ?? ''), true);
        if (\is_array($ver)) {
            foreach ($ver as $v) {
                $gia = (string) ($v['giaphienban'] ?? '0');
                $chips[] = "<div\n"
                    . "                        class=\"size-item product-ver-item\"\n"
                    . "                        data-item=\"" . ($v['tenphienban'] ?? '') . "\"\n"
                    . "                        data-price=\"" . $gia . "\"\n"
                    . "                        data-price-format=\"" . $this->money((int) $gia) . " đ\"\n"
                    . "                    >\n"
                    . "                        " . ($v['motaphienban'] ?? '') . "\n"
                    . "                    </div>";
            }
        }
        $chipsHtml = $chips !== [] ? "\n                    " . implode("\n                    ", $chips) . "\n" : "\n";

        // ---- giá detail: pricekm > price (text) ; cả hai rỗng/0 => rỗng ----
        $pk = (int) $p['pricekm'];
        $praw = \trim((string) $p['price']);
        $pnum = (int) $praw;
        if ($pk > 0) {
            $priceText = $this->money($pk) . ' đ';
        } elseif ($pnum > 0) {
            $priceText = $this->money($pnum) . ' đ';
        } else {
            $priceText = ($praw !== '' && $praw !== '0') ? $praw : '';
        }

        // ---- related: cùng id_category, thu_tu DESC, name ASC, 8, loại self ----
        $rel = [];
        try {
            $rel = $this->dbal->database()->select()->from('products')
                ->where('category_id', $idc)
                ->where('is_active', 1)
                ->orderBy('sort_order', 'DESC')
                ->orderBy('title', 'ASC')
                ->fetchAll();
            $rel = \App\Support\Legacy::mapAll($rel, 'product');
        } catch (\Throwable) {
        }
        $cards = [];
        foreach ($rel as $rp) {
            if ((int) $rp['id_product'] === (int) $p['id_product']) {
                continue;
            }
            $cards[] = $this->buildRelatedCard($rp, $catUrl);
            if (\count($cards) === 8) {
                break;
            }
        }
        // flex-container: 0 card => "\n"; n card => "\n\n" + cards + "\n\n".
        $relatedHtml = $cards !== [] ? "\n\n" . implode("\n\n\n", $cards) . "\n\n" : "\n";

        // Tag mà Stempler chuẩn hoá khi compile (attr đa dòng, " />") => raw.
        $addcart = '/addcart/' . $purl;
        $qtyInputHtml = '<input type="text" id="qty" name="qty" value="1" />';
        $voucherInputHtml = "<input\n"
            . "                    type=\"text\"\n"
            . "                    name=\"voucher\"\n"
            . "                    id=\"voucher\"\n"
            . "                    style=\"width: 250px; font-size: 16px; padding: 10px; border-radius: 25px\"\n"
            . "                    placeholder=\"Mã giảm giá\"\n"
            . "                />";
        $voucherSpanHtml = "<span\n"
            . "                    class=\"voucher_value\"\n"
            . "                    style=\"color: #0f75bc; font-family: 'Muli-B'; font-size: 18px\"\n"
            . "                ></span>";
        $buttonsHtml = "<div\n"
            . "                    class=\"flex-container\"\n"
            . "                    style=\"justify-content: flex-start; align-items: center\"\n"
            . "                >\n"
            . "                    <a class=\"buynow-btn\" href=\"" . $addcart . "\">\n"
            . "                        <i class=\"fas fa-cart-plus\"></i> Mua hàng ngay\n"
            . "                    </a>\n"
            . "\n"
            . "                    <a class=\"addcart-btn\" href=\"" . $addcart . "\">\n"
            . "                        <i class=\"fas fa-arrow-right\"></i> Thêm vào giỏ hàng</a\n"
            . "                    >\n"
            . "                </div>";
        $logoImgHtml = '<img src="/uploaded/logo/logo.png" alt="" width="40px" />';
        $cartHiddenHtml = '<input type="hidden" id="link_to_cart" value="' . $addcart . '" />';
        // Comment footer cuối view (303 byte) — expr thay vì 2 tag lẻ (parser lỗi).
        $footerCommentHtml = '<!--
<div style="background: #1c4d99;">
    <div class="grid" >
        











<ul class="menufooter">
</ul>











    </div>
</div>

<a class="js-open-modal  dang-ky-tu-van hide-on-tab" data-modal-id="popupDangKy" href="#">
    <img src="/images/dang-ky-tu-van.gif" width="150"  > 

</a>

-->' . "\n";

        $crumb = $this->crumbChain($cat);
        $absUrl = SiteContext::HOST . $catUrl . $purl;

        return Response::html($this->render('product/show', [
            'page_title'        => $name,
            'page_description'  => (string) ($p['description'] ?? ''),
            'page_keywords'     => (string) ($p['keywords'] ?? ''),
            'page_url'          => $absUrl,
            'page_image'        => SiteContext::HOST . (string) $p['image'],
            'meta_content'      => (string) ($p['tags'] ?? ''),
            'canonicalTag'      => '',
            'crumbPath'         => $crumb['html'] !== '' ? $crumb['html'] : "<a href='/san-pham/'>Sản phẩm</a>",
            // Tag-only line {!! !!} nuốt newline kế tiếp => tự nối "\n".
            'ldJson'            => $this->buildDetailLdJson($p, $absUrl) . "\n",
            'galleryTopHtml'    => $galleryTop,
            'galleryThumbsHtml' => $galleryThumbs,
            'name'              => $name,
            'sku'               => (string) ($p['ma'] ?? ''),
            'priceText'         => $priceText,
            'chipsHtml'         => $chipsHtml,
            'accessoryHtml'     => ((string) ($p['accessories'] ?? '') !== '' ? "\n                " . (string) $p['accessories'] : '') . "\n",
            'addcartUrl'        => '/addcart/' . $purl,
            'idcat'             => self::PRODUCT_IDCAT[$idc] ?? 0,
            'introHtml'         => (string) ($p['intro_html'] ?? '') . "\n",
            'contentHtml'       => (string) ($p['content'] ?? '') . "\n",
            'qtyInputHtml'      => $qtyInputHtml . "\n",
            'voucherInputHtml'  => $voucherInputHtml . "\n",
            'voucherSpanHtml'   => $voucherSpanHtml . "\n",
            'buttonsHtml'       => $buttonsHtml . "\n",
            'logoImgHtml'       => $logoImgHtml . "\n",
            'cartHiddenHtml'    => $cartHiddenHtml . "\n",
            'footerCommentHtml' => $footerCommentHtml,
            'relatedHtml'       => $relatedHtml,
        ]));
    }

    /** Thumb gallery: /temp/-{X}_cr_144x144.{ext} (X = top bỏ /temp/ và _rs1_WxH.ext). */
    private function thumb144(string $top): string
    {
        $p = $top;
        if (\str_starts_with($p, '/temp/')) {
            $p = \substr($p, 6);
        }
        if (\preg_match('/^(.*)_rs1_\d+x\d+\.([A-Za-z0-9]+)$/', $p, $m) === 1) {
            return '/temp/-' . $m[1] . '_cr_144x144.' . $m[2];
        }

        return '/temp/-' . $p;
    }

    /**
     * Thẻ related (chi tiết) — byte-exact theo mirror: hvr-show (không addcart),
     * comment intro 3sp, c10 trong producthot-box, không badge sale-off.
     *
     * @param array<string, mixed> $rp
     */
    private function buildRelatedCard(array $rp, string $catUrl): string
    {
        $purl = (string) $rp['url'];
        $name = (string) $rp['name'];
        $href = $catUrl . $purl;
        $thumb = $this->thumbUrl((string) $rp['image']);
        $intro = (string) ($rp['intro'] ?? '');

        $pk = (int) $rp['pricekm'];
        $praw = \trim((string) $rp['price']);
        $pnum = (int) $praw;
        $old = ($pk > 0 && $pnum > 0) ? $this->money($pnum) . ' đ' : '';
        if ($pk > 0) {
            $cur = $this->money($pk) . ' đ';
        } elseif ($pnum > 0) {
            $cur = $this->money($pnum) . ' đ';
        } else {
            $cur = ($praw !== '' && $praw !== '0') ? $praw : '';
        }

        return '                    <div class="cell-1-4 tab-cell-1-2">'
            . "\n" . '                        <div class="producthome-item">'
            . "\n" . '                            <div class="img-hv">'
            . "\n" . '                                <a href="' . $href . '" class="img-shine"> <img src="' . $thumb . '" alt="' . $name . '" width="100%" > </a>'
            . "\n" . '                                <div class="hvr-show">'
            . "\n" . '                                    <a href="/addcart/' . $purl . '" title="Thêm vào giỏ hàng"'
            . "\n" . '                                        ><i class="fas fa-cart-plus"></i'
            . "\n" . '                                    ></a>'
            . "\n" . '                                </div>'
            . "\n" . '                            </div>'
            . "\n"
            . "\n" . '                            <div class="producthot-box">'
            . "\n" . '                                <h3>'
            . "\n" . '                                    <a'
            . "\n" . '                                        href="' . $href . '"'
            . "\n" . '                                        class="producthot-item__name text-line-2"'
            . "\n" . '                                    >'
            . "\n" . '                                        ' . $name
            . "\n" . '                                    </a>'
            . "\n" . '                                </h3>'
            . "\n" . '                                <!--   <div class="producthot-item__intro text-line-2">'
            . "\n" . '                                ' . $intro
            . "\n" . '                            </div> -->'
            . "\n" . '                                <div class="c10"></div>'
            . "\n"
            . "\n" . '                                <div class="producthot__price">'
            . "\n" . '                                    <span class="producthot__price-old"'
            . "\n" . '                                        >' . $old . ' <span style="margin-right: 5px"></span'
            . "\n" . '                                    ></span>'
            . "\n" . '                                    <span class="producthot__price-current">' . $cur . '</span>'
            . "\n" . '                                </div>'
            . "\n" . '                            </div>'
            . "\n"
            . "\n" . '                            <div class="c10"></div>'
            . "\n" . '                        </div>'
            . "\n" . '                    </div>';
    }

    /** ld+json Product chi tiết — byte-exact (price = price thô, text => '0'). */
    private function buildDetailLdJson(array $p, string $absUrl): string
    {
        $name = (string) $p['name'];
        $image = SiteContext::HOST . (string) $p['image'];
        $desc = (string) ($p['description'] ?? '');
        $ma = (string) ($p['ma'] ?? '');
        $praw = \trim((string) ($p['price'] ?? ''));
        $price = (\is_numeric($praw) && (int) $praw > 0) ? (string) (int) $praw : '0';

        return "<script type=\"application/ld+json\">\n"
            . "    {\n"
            . "        \"@context\": \"https://schema.org/\",\n"
            . "        \"@type\": \"Product\",\n"
            . "        \"name\": \"" . $name . "\",\n"
            . "        \"image\": \"" . $image . "\",\n"
            . "        \"description\": \"" . $desc . "\",\n"
            . "        \"brand\": {\n"
            . "            \"@type\": \"Brand\",\n"
            . "            \"name\": \"XanhVina\"\n"
            . "        },\n"
            . "        \"sku\": \"" . $ma . "\",\n"
            . "        \"offers\": {\n"
            . "            \"@type\": \"Offer\",\n"
            . "            \"url\": \"" . $absUrl . "\",\n"
            . "            \"priceCurrency\": \"VND\",\n"
            . "            \"price\": \"" . $price . "\",\n"
            . "            \"priceValidUntil\": \"2023-12-31\",\n"
            . "            \"availability\": \"https://schema.org/InStock\",\n"
            . "            \"itemCondition\": \"https://schema.org/NewCondition\"\n"
            . "        },\n"
            . "        \"aggregateRating\": {\n"
            . "            \"@type\": \"AggregateRating\",\n"
            . "            \"ratingValue\": \"4.8\",\n"
            . "            \"bestRating\": \"5\",\n"
            . "            \"worstRating\": \"1\",\n"
            . "            \"ratingCount\": \"50\"\n"
            . "        }\n"
            . "    }\n"
            . "</script>";
    }

    /** idcat LIVE (ajaxvoucher) theo id_category local — trích từ 368 mirror. */
    private const PRODUCT_IDCAT = [
        1 => 8, 2 => 23, 3 => 108, 4 => 123, 5 => 124, 6 => 115, 9 => 141,
        10 => 136, 11 => 121, 12 => 131, 13 => 140, 14 => 117, 20 => 114,
        21 => 133, 22 => 132, 23 => 118, 24 => 139, 25 => 122, 26 => 134,
        27 => 125, 30 => 144, 31 => 135, 32 => 137, 33 => 69, 34 => 98,
        37 => 91, 62 => 15, 67 => 154, 68 => 152,
    ];

    /** @param array<string, mixed> $cat */
    private function dispatch(array $cat, Request $request, int $page): Response
    {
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
                return $this->renderProductCategory($cat, $request, $page);
            case 'news':
                return $this->renderNewsList($cat, $page);
            default:
                return $this->renderGeneric($cat);
        }
    }

    /** @return array<string, mixed>|null */
    private function findCategory(string $alias): ?array
    {
        // /tin-tuc/ không có dòng category production: id 46 ở local là 'Trang
        // chủ' (url '/') nên phải tổng hợp row danh mục tin tức (data_type news).
        if ($alias === 'tin-tuc') {
            return [
                'id_category' => 46,
                'name'        => 'Tin tức',
                'url'         => '/tin-tuc/',
                'data_type'   => 'news',
                'parentid'    => 0,
                'active'      => 1,
            ];
        }

        $url = '/' . trim($alias, '/') . '/';
        try {
            $rows = $this->dbal->database()->select()->from('categories')
                ->where('url', $url)->where('is_active', 1)->limit(1)->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'category');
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

    private function renderProductCategory(array $cat, Request $request, int $page = 1): Response
    {
        $idc = (int) ($cat['id_category'] ?? 0);
        $pr = $this->csv((string) ($request->input('pr') ?? ''));
        $sz = $this->csv((string) ($request->input('sz') ?? ''));

        // Listing live: subtree(idc) ∪ groupcat — đúng truy vấn legacy module product.
        $index = $this->categoryIndex();
        $sub = $this->subtreeIds($idc, $index);
        $rows = [];
        try {
            $rows = $this->dbal->database()->select()->from('products')
                ->where('category_id', 'IN', $sub)
                ->orWhere('group_category_ids', 'LIKE', '%:' . $idc . ':%')
                ->wrapWhere()
                ->where('is_active', 1)
                ->orderBy('sort_order', 'DESC')
                ->orderBy('title', 'ASC')
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'product');
        } catch (\Throwable) {
            $rows = [];
        }

        $items = [];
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

        $perPage = 15;
        $total = \count($items);
        $pages = \max(1, (int) \ceil($total / $perPage));
        $current = \min(\max(1, $page), $pages);
        $slice = \array_slice($items, ($current - 1) * $perPage, $perPage);

        $base = \rtrim((string) ($cat['url'] ?? ''), '/');
        $crumb = $this->crumbChain($cat);
        $showMenuleft = !\in_array((string) ($cat['url'] ?? ''), [
            '/flashsale/', '/top-san-pham-ban-chay/', '/trai-cay-gia/',
        ], true);

        return Response::html($this->render('product/index', [
            'cat'          => $cat,
            // Tag-only line {!! !!} không phát newline => tự nối "\n" vào cuối chuỗi.
        'cardsHtml'    => $this->buildCardsHtml($slice, $index) . "\n",
            // Tag-only line {!! !!} nuốt newline kế tiếp => tự nối "\n" vào cuối.
        'pagingHtml'   => $this->buildPagingHtml($base, $current, $pages) . "\n",
            'ldJson'       => self::LD_JSON,
            'crumbPath'    => $crumb['html'] !== '' ? $crumb['html'] : "<a href='/san-pham/'>Sản phẩm</a>",
            'menuleftHtml' => $showMenuleft ? $this->renderMenuleft($crumb['ids']) : "\n",
            'sortByHtml'   => $this->sortSelectHtml(),
            'page_title'   => (string) (($cat['title'] ?? '') !== '' ? $cat['title'] : ($cat['name'] ?? 'Danh mục')),
            'page_description' => (string) ($cat['description'] ?? ''),
            'page_keywords'    => (string) ($cat['keywords'] ?? ''),
            'page_url'         => SiteContext::HOST . (string) ($cat['url'] ?? ''),
        ]));
    }

    /**
     * Listing tin tức (data_type = 'news'): 5 danh mục 46/58/59/60/63.
     * Truy vấn y legacy newsList(): subtree(idc) ∪ groupcat, ORDER BY thu_tu
     * DESC, name ASC, 20 item/trang, phân trang cửa sổ 6.
     *
     * @param array<string, mixed> $cat
     */
    private function renderNewsList(array $cat, int $page): Response
    {
        $idc = (int) ($cat['id_category'] ?? 0);
        $index = $this->categoryIndex();
        $sub = $this->subtreeIds($idc, $index);

        try {
            $rows = $this->dbal->database()->select()->from('content')
                ->where('category_id', 'IN', $sub)
                ->orWhere('group_category_ids', 'LIKE', '%:' . $idc . ':%')
                ->wrapWhere()
                ->where('type', 'news')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'DESC')
                ->orderBy('title', 'ASC')
                ->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'content');
        } catch (\Throwable) {
            $rows = [];
        }

        $total = \count($rows);
        $pages = \max(1, (int) \ceil($total / NewsLister::PER_PAGE));
        $current = \min(\max(1, $page), $pages);
        $slice = \array_slice($rows, ($current - 1) * NewsLister::PER_PAGE, NewsLister::PER_PAGE);

        $name = (string) ($cat['name'] ?? '');
        $base = \rtrim((string) ($cat['url'] ?? ''), '/');
        $suffix = $current > 1 ? ' - page ' . $current : '';

        return Response::html($this->render('news/index', [
            'crumbHtml'       => NewsLister::crumbHtml($idc, $name),
            'catName'         => $name,
            'itemsHtml'       => NewsLister::itemsHtml($slice),
            'pagingBlock'     => $this->buildPagingHtml($base, $current, $pages, NewsLister::PAGING_WINDOW),
            'page_title'      => $name . $suffix,
            'page_description' => self::NEWS_DESC . $suffix,
            'page_keywords'   => $suffix,
            'page_url'        => \App\Foundation\Site\SiteContext::HOST . (string) ($cat['url'] ?? '') . ($current > 1 ? 'page-' . $current . '/' : ''),
            'canonicalTag'    => $current > 1 ? '<link rel="canonical" href="' . \App\Foundation\Site\SiteContext::HOST . (string) ($cat['url'] ?? '') . '" />' : '',
        ]));
    }

    /** Meta description của 5 danh mục tin live (settings.site_description = ''). */
    private const NEWS_DESC = 'Xanhvina chuyên cung cấp cây cảnh giả trang trí nội ngoại thất giá tốt nhất tại HN, TPHCM, liên hệ ngay 0898.596.933 để tư vấn mua hàng';

    /** ld+json tĩnh — byte-exact (734 ký tự), có trong mọi trang listing live. */
    private const LD_JSON = "<script type=\"application/ld+json\">
    {
        \"@context\": \"https://schema.org\",
        \"@type\": \"NewsArticle\",
        \"mainEntityOfPage\": {
            \"@type\": \"WebPage\",
            \"@id\": \"https://xanhvina.com\"
        },
        \"headline\": \"\",
        \"image\": [\"https://xanhvina.com\"],
        \"datePublished\": \"\",
        \"dateModified\": \"\",
        \"author\": {
            \"@type\": \"Person\",
            \"name\": \"Admin\"
        },
        \"publisher\": {
            \"@type\": \"Organization\",
            \"name\": \"XanhVina\",
            \"logo\": {
                \"@type\": \"ImageObject\",
                \"url\": \"https://xanhvina.com/uploaded/logo/logo.png\"
            }
        },
        \"description\": \"\"
    }
</script>";

    /**
     * Đọc toàn bộ category → ['byId' => [id => row], 'children' => [parentId => [id..]]].
     *
     * @return array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>}
     */
    private function categoryIndex(): array
    {
        $byId = [];
        $children = [];
        try {
            $rows = $this->dbal->database()->select()->from('categories')->fetchAll();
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

    /**
     * Chuỗi HTML các thẻ sản phẩm listing — byte-exact theo live.
     * Mỗi trang luôn kèm đúng 2 ô trống padding (ô đầu có blank line phía trước).
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array{byId: array<int, array<string, mixed>>, children: array<int, array<int, int>>} $index
     */
    private function buildCardsHtml(array $rows, array $index): string
    {
        $cells = [];
        foreach ($rows as $r) {
            $url = (string) ($r['url'] ?? '');
            $name = (string) ($r['name'] ?? '');
            $intro = (string) ($r['intro'] ?? '');
            $price = (string) ($r['price'] ?? '');
            $pricekm = (string) ($r['pricekm'] ?? '');
            $pcid = (int) ($r['id_category'] ?? 0);
            $href = (string) ($index['byId'][$pcid]['url'] ?? '') . $url;
            $thumb = $this->thumbUrl((string) ($r['image'] ?? ''));

            $priceN = \ctype_digit($price) ? (int) $price : 0;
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
                    $sale = '                            <div class="home-product-item__sale-off">' . "\n"
                        . '                                <span class="home-product-item__sale-off-percent">-' . $pct . '%</span>' . "\n"
                        . '                                <span class="home-product-item__sale-off-label">GIẢM</span>' . "\n"
                        . '                            </div>' . "\n";
                }
            }

            $cells[] =
                '                    <div class="cell-1-3 tab-cell-1-2">' . "\n"
                . '                        <div class="producthome-item">' . "\n"
                . '                            <div class="img-hv">' . "\n"
                . '                                <a href="' . $href . '" class="img-shine"> <img src="' . $thumb . '" alt="' . $name . '" width="100%" > </a>' . "\n"
                . "\n"
                . '                                <a class="addcart" href="/addcart/' . $url . '" title="Thêm vào giỏ hàng"' . "\n"
                . '                                    ><i class="fas fa-cart-plus"></i' . "\n"
                . '                                ></a>' . "\n"
                . '                            </div>' . "\n"
                . "\n"
                . '                            <div class="producthot-box">' . "\n"
                . '                                <h3>' . "\n"
                . '                                    <a' . "\n"
                . '                                        href="' . $href . '"' . "\n"
                . '                                        class="producthot-item__name text-line-2"' . "\n"
                . '                                        >' . $name . '</a' . "\n"
                . '                                    >' . "\n"
                . '                                </h3>' . "\n"
                . '                                <!--    <div class="producthot-item__intro text-line-2">' . $intro . ' </div>  -->' . "\n"
                . "\n"
                . '                                <div class="c5"></div>' . "\n"
                . "\n"
                . '                                <div class="producthot__price">' . "\n"
                . '                                    <span class="producthot__price-old"' . "\n"
                . '                                        >' . $old . ' <span style="margin-right: 5px"></span' . "\n"
                . '                                    ></span>' . "\n"
                . '                                    <span class="producthot__price-current">' . $cur . '</span>' . "\n"
                . '                                </div>' . "\n"
                . '                            </div>' . "\n"
                . '                            <div class="c10"></div>' . "\n"
                . $sale
                . '                        </div>' . "\n"
                . '                    </div>';
        }

        $cells[] = "\n" . '                    <div class="cell-1-3 tab-cell-1-2"></div>';
        $cells[] = '                    <div class="cell-1-3 tab-cell-1-2"></div>';

        return \implode("\n", $cells);
    }

    /**
     * Pager `paging1 pagination` — byte-exact: cửa sổ 8 số, mũi tên dạng page-N/ .
     * Trang đơn (total<=1) => '' (view vẫn in 16 khoảng trắng cho khớp live).
     */
    private function buildPagingHtml(string $base, int $cur, int $total, int $win = 8): string
    {
        if ($total <= 1) {
            return '';
        }
        $cs = \intdiv($cur - 1, $win) * $win + 1;
        $ce = \min($total, $cs + $win - 1);
        $prevT = \max(1, $cs - 1);
        $nxtT = \min($total, $ce + 1);

        $dlCls = $cur === 1 ? 'page disabled' : 'page ';
        $dl = "<a href='{$base}/page-1/' class='{$dlCls}' ><span><strong> <i class='fa fa-angle-double-left pagination-item-icon'></i>  </strong></span></a>";
        $l = "<a href='{$base}/page-{$prevT}/' class='{$dlCls}' ><span><strong> <i class='fa fa-angle-left pagination-item-icon'></i> </strong></span></a>";

        $nums = '';
        for ($n = $cs; $n <= $ce; $n++) {
            if ($n === $cur) {
                $nums .= "<a class='clicked pagination-item__clicked'>&nbsp;<span>{$n}</span>&nbsp;</a>";
            } elseif ($n === 1) {
                $nums .= "<a  href='{$base}/' class='page pagination-item' >&nbsp;<span>{$n}</span>&nbsp;</a>";
            } else {
                $nums .= "<a href='{$base}/page-{$n}/' class='page pagination-item' >&nbsp;<span>{$n}</span>&nbsp;</a>";
            }
        }

        $rCls = $cur === $total ? 'page disabled' : 'page ';
        $r = "<a href='{$base}/page-{$nxtT}/'  class='{$rCls}'><span><strong> <i class='fa fa-angle-right pagination-item-icon'></i> </strong></span></a>";
        $dr = "<a href='{$base}/page-{$total}/'  class='{$rCls}'><span><strong>  <i class='fa fa-angle-double-right pagination-item-icon'></i> </strong></span></a>";

        return "<div class='paging1 pagination '>" . $dl . $l . $nums . ' ' . $r . ' ' . $dr . '</div>';
    }

    /** Ảnh thumbnail listing theo tên cropimage legacy: /temp/{dir}_{stem}_cr_384x384.{ext}. */
    private function thumbUrl(string $image): string
    {
        $src = \str_replace('//', '/', \rawurldecode($image));
        $pos = \strrpos($src, '/');
        $dir = $pos === false ? '' : \substr($src, 0, $pos);
        $base = $pos === false ? $src : \substr($src, $pos + 1);
        $dot = \strrpos($base, '.');
        $ext = $dot === false ? '' : \substr($base, $dot + 1);
        $stem = $dot === false ? $base : \substr($base, 0, $dot);

        return '/temp/' . \str_replace('/', '-', $dir) . '_' . $stem . '_cr_384x384.' . $ext;
    }

    /** Số nguyên → '1,550,000' (number_format mặc định). */
    private function money(int $n): string
    {
        return \number_format($n);
    }

    /**
     * Breadcrumb đúng legacy Get_Main_Cat_Name_path(): đệ quy cha, href nháy
     * đơn, phân cách &nbsp;<i class='fa fa-angle-right'></i>&nbsp;.
     * Trả về ['html' => chuỗi crumb, 'ids' => [id hiện tại + tổ tiên]].
     *
     * @return array{html: string, ids: array<int, int>}
     */
    private function crumbChain(?array $category): array
    {
        $ids = [];
        $html = $this->crumbCat((int) ($category['id_category'] ?? 0), $ids);

        return ['html' => $html, 'ids' => $ids];
    }

    /** @param array<int, int> $ids */
    private function crumbCat(int $idc, array &$ids): string
    {
        if ($idc <= 0) {
            return '';
        }
        try {
            $db = $this->dbal->database();
            $rows = $db->select()->from('categories')
                ->where('is_active', 1)->where('id', $idc)->limit(1)->fetchAll();
            if ($rows === []) {
                return '';
            }
            $rs = \App\Support\Legacy::map($rows[0], 'category');
            $ids[] = $idc;
            $str = "<a href='/" . ltrim((string) ($rs['url'] ?? ''), '/') . "'>"
                . strip_tags((string) ($rs['name'] ?? '')) . '</a>';
            // Legacy: tồn tại dòng cha (KHÔNG lọc active) thì mới nối; cha inactive
            // => đệ quy trả '' → crumb có phần giữa rỗng (vd. binh-hoa-gom-su).
            $pid = (int) ($rs['parentid'] ?? 0);
            if ($pid > 0) {
                $parents = $db->select()->from('categories')
                    ->where('id', $pid)->limit(1)->fetchAll();
                if ($parents !== []) {
                    $str = $this->crumbCat($pid, $ids)
                        . "&nbsp;<i class='fa fa-angle-right'></i>&nbsp;" . $str;
                }
            }
        } catch (\Throwable) {
            return '';
        }

        return $str;
    }

    /**
     * Cột trái menuleft — dựng CHUỖI HTML byte-exact theo live (không dùng
     * view vì Stempler parse <html> sẽ chuẩn hoá khoảng trắng trong thẻ).
     * Nguồn: danh mục vitri :menutop: + con + cháu, sort thu_tu ASC, name ASC
     * (đúng listSubCat legacy). Trả về phần từ title-left đến </script> kèm
     * newline kết thúc; chuỗi rỗng => "\\n" (trang không có menuleft).
     *
     * @param array<int, int> $activeIds
     */
    private function renderMenuleft(array $activeIds): string
    {
        // Id hiển thị live (mnu_{id}) khác id synthetic trong DB của mình.
        $mnuMap = [
            '/cay-gia/'       => 23,
            '/co-la-reu-gia/' => 131,
            '/hoa-gia/'       => 118,
            '/chau-cay-canh/' => 69,
        ];
        $active = array_flip($activeIds);
        try {
            $db = $this->dbal->database();
            $roots = $db->select()->from('categories')
                ->where('is_active', 1)->where('position', 'LIKE', '%:menutop:%')
                ->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->fetchAll();
            $roots = \App\Support\Legacy::mapAll($roots, 'category');
        } catch (\Throwable) {
            return "\n";
        }

        $out = '';
        foreach ($roots as $root) {
            $out .= '<div class="title-left"> <a href="' . $this->menuLink((string) ($root['url'] ?? '')) . '">'
                . strip_tags((string) ($root['name'] ?? '')) . '</a></div>' . "\n\n"
                . '<ul class="menuleft">' . "\n";

            try {
                $children = $db->select()->from('categories')
                    ->where('is_active', 1)->where('parent_id', (int) $root['id_category'])
                    ->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->fetchAll();
                $children = \App\Support\Legacy::mapAll($children, 'category');
            } catch (\Throwable) {
                $children = [];
            }

            foreach ($children as $c) {
                $cid = (int) $c['id_category'];
                $url = (string) ($c['url'] ?? '');
                $act = isset($active[$cid]) ? 'actived' : '';
                $mnu = $mnuMap[$url] ?? $cid;
                try {
                    $subs = $db->select()->from('categories')
                        ->where('is_active', 1)->where('parent_id', $cid)
                        ->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->fetchAll();
                    $subs = \App\Support\Legacy::mapAll($subs, 'category');
                } catch (\Throwable) {
                    $subs = [];
                }

                $out .= '    <li class="' . $act . '">' . ' ' . "\n"
                    . '        <a href="' . $this->menuLink($url) . '"> '
                    . strip_tags((string) ($c['name'] ?? '')) . ' ';
                if ($subs !== []) {
                    $out .= '<i class="fa fa-chevron-down show-sub-menu" id=mnu_' . $mnu . ' ></i>  ';
                }
                $out .= '</a>' . "\n";

                if ($subs !== []) {
                    $out .= '        <ul class="mnu_' . $mnu . '">' . "\n";
                    foreach ($subs as $s) {
                        $sid = (int) $s['id_category'];
                        // Legacy: sub name KHÔNG strip_tags.
                        $out .= '            <li class="' . (isset($active[$sid]) ? 'actived' : '') . '">' . ' ' . "\n"
                            . '                <a href="' . $this->menuLink((string) ($s['url'] ?? '')) . '">'
                            . (string) ($s['name'] ?? '') . '</a>' . "\n"
                            . '            </li>        ' . "\n";
                    }
                    $out .= '        </ul>' . "\n\n";
                }
                $out .= '    </li>        ' . "\n";
            }

            $out .= '</ul>' . "\n"
                . '<div class="c20"></div>' . "\n\n\n"
                . "<script>\n"
                . "    $(\".show-sub-menu\").click(function () {\n"
                . "        $(\".\" + $(this).attr(\"id\")).slideDown();\n"
                . "        return false;\n"
                . "    });\n"
                . "</script>\n\n\n\n";
        }

        return $out !== '' ? $out : "\n";
    }

    private function menuLink(string $url): string
    {
        return '/' . ltrim($url, '/');
    }

    /**
     * Sort <select> nhiều dòng đúng byte live (Stempler chuẩn hoá thẻ trong
     * template nên phải build ở đây rồi echo raw).
     */
    private function sortSelectHtml(): string
    {
        return <<<'HTML'
<select
                            name="sort"
                            id="sortBy"
                            class="txt-contact"
                            style="width: 165px; float: right; background: transparent"
                        >
                            <option value="">Sắp xếp theo</option>

                            <option value="0">Mới nhất</option>
                            <option value="1">Giá từ thấp đến cao</option>
                            <option value="2">Giá từ cao đến thấp</option>
                        </select>
HTML;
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
            $rows = $this->dbal->database()->select()->from('categories')
                ->where('parent_id', $idc)->where('is_active', 1)
                ->orderBy('sort_order')->fetchAll();

            return \App\Support\Legacy::mapAll($rows, 'category');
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