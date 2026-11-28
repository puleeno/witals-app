@php
$items = $items ?? [];
$menu = $menu ?? [];
$cat = $cat ?? null;
$dir = (string)($dir_path ?? '');
$catImage = $cat && !empty($cat['image']) ? $dir . '/' . ltrim((string)$cat['image'], '/') : '/uploaded/pic-cat/pic-default.jpg';
$catName = $cat['name'] ?? 'Sản phẩm';
$catUrl = $cat['url'] ?? '';
$productBase = '/san-pham';
$addcartBase = '/addcart';

$children = function (int $pid) use (&$children, $menu) {
    $out = [];
    foreach ($menu as $m) {
        if ((int)($m['parentid'] ?? 0) === $pid) {
            $out[] = $m;
        }
    }
    return $out;
};
$renderMenu = function (array $rows, int $level = 0, int $parentId = 0) use (&$renderMenu, $children) {
    if ($rows === []) return '';
    $cls = $level === 0 ? 'menuleft' : 'mnu_' . $parentId;
    $h = '<ul class="' . $cls . '">';
    foreach ($rows as $r) {
        $id = (int)($r['id_category'] ?? 0);
        $sub = $children($id);
        $h .= '<li class=""><a href="/' . htmlspecialchars((string)($r['url'] ?? ''), ENT_QUOTES) . '">'
            . htmlspecialchars((string)($r['name'] ?? ''), ENT_QUOTES);
        if ($sub) {
            $h .= ' <i class="fa fa-chevron-down show-sub-menu" id="mnu_' . $id . '"></i>';
        }
        $h .= '</a>';
        if ($sub) {
            $h .= $renderMenu($sub, $level + 1, $id);
        }
        $h .= '</li>';
    }
    return $h . '</ul>';
};
$topMenu = $children(0);
@endphp

<div class="img-poster" style="position:relative">
    <a class="hide-on-tab" href=""><img src="{{ $catImage }}" alt="" style="width:100%"/></a>
</div>
<div class="c"></div>
<div class="crumb"><div class="grid"><a href="/">Trang chủ</a> <i class="fa fa-angle-right"></i> {!! $crumbPath ?? '<a href="/san-pham/">Sản phẩm</a>' !!}</div><div class="c5"></div></div>
<div class="c10"></div>

<div class="flashsale-wrapper">
    <div class="grid">
        <div class="text-center"><div style="padding:10px 0px"></div></div>
        <div class="flex-container">
            <div class="cell-1-4 hide-on-tab">
                <div class="title-left"> <a href="{{ $productBase }}/">Sản phẩm</a></div>
                {!! $renderMenu($topMenu) !!}
                <div class="c20"></div>

<script>
    $(".show-sub-menu").click(function () {
        $("." + $(this).attr("id")).slideDown();
        return false;
    });
</script>

                <div class="c20"></div>

<div class="filter-group scroll">
    <div class="title-page" style="font-size:20px;">
        Mức giá
    </div>
    <div class="c20"></div>


    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_1" value="1" name="pr">
        <label for="pr_1">&lt; 100.000 VNĐ</label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_2" value="2" name="pr">
        <label for="pr_2">100.000 - 500.000</label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_4" value="4" name="pr">
        <label for="pr_4">500.000 - 1.000.000</label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_5" value="5" name="pr">
        <label for="pr_5">1.000.000 - 3.000.000</label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_7" value="7" name="pr">
        <label for="pr_7">3.000.000 - 5.000.000</label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="pr_8" value="8" name="pr">
        <label for="pr_8">Trên 5.000.000 VNĐ</label>
    </div>

</div>
<div class="c30"></div>
<div class="filter-group scroll">
    <div class="title-page" style="font-size:20px;">
        Kích thước
    </div>
    <div class="c20"></div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="sz_7" value="7" name="sz">
        <label for="sz_7"> Từ 10cm-20cm </label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="sz_5" value="5" name="sz">
        <label for="sz_5"> 20cm-50cm </label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="sz_4" value="4" name="sz">
        <label for="sz_4"> 50cm-100cm </label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="sz_2" value="2" name="sz">
        <label for="sz_2"> 100cm-200cm </label>
    </div>
    <div class="item-filter">
        <input type="checkbox" class="filter-check" id="sz_1" value="1" name="sz">
        <label for="sz_1"> &gt;200cm </label>
    </div>



</div>

<div class="c10"></div>

<div>
	<a href="#" class="btn-filter" onClick="$('#searchForm').submit(); return false;"><i class="fas fa-search"></i> Xem kết quả </a>
</div>

<script>
$(".filter-check").click(function(){

	var price_range = [];
	$.each($("input[name='pr']:checked"), function(){
		price_range.push($(this).val());
	});
	$("#filter_pr").val(price_range.join(","));


	var size_range = [];
	$.each($("input[name='sz']:checked"), function(){
		size_range.push($(this).val());
	});
	$("#filter_sz").val(size_range.join(","));

});



</script>

<form action="" method="GET" id="searchForm" enctype="multipart/form-data" >

<input type="hidden" id="filter_pr" name="pr" value="0"/>
<input type="hidden" id="filter_sz" name="sz" value="0"/>
<input type="hidden" id="sort_type" name="ss" value="0"/>



</form>




            </div>
            <div class="cell-3-4 tab-cell-1-1">
                <div class="title-left">{{ $catName }}</div>
                <div class="c10"></div>
                <div class="flex-container">
                    @foreach($items as $i)
                    @php
                        $price = (float)($i['price'] ?? 0);
                        $pricekm = (float)($i['pricekm'] ?? 0);
                        $priceOut = $pricekm > 0 ? number_format($pricekm) . ' đ' : ($price > 0 ? number_format($price) . ' đ' : (string)($i['price'] ?? ''));
                        $pricekmOut = $pricekm > 0 ? number_format($price) . ' đ' : '';
                        $sale = '';
                        if ($pricekm > 0 && $price > 0) {
                            $disc = (int)floor((($price - $pricekm) / $price) * 100);
                            if ($disc > 0) {
                                $sale = '<div class="home-product-item__sale-off"><span class="home-product-item__sale-off-percent">-' . $disc . '%</span><span class="home-product-item__sale-off-label">GIẢM</span></div>';
                            }
                        }
                    @endphp
                    <div class="cell-1-3 tab-cell-1-2">
                        <div class="producthome-item">
                            <div class="img-hv">
                                <a href="{{ $productBase }}/{{ $i['url'] ?? '' }}" class="img-shine" title="{{ $i['name'] ?? '' }}">
                                    <img src="{{ $i['image'] ?? '' }}" alt="{{ $i['name'] ?? '' }}" style="width:100%">
                                </a>
                                <a class="addcart" href="{{ $addcartBase }}/{{ $i['url'] ?? '' }}" title="Thêm vào giỏ hàng"><i class="fas fa-cart-plus"></i></a>
                            </div>
                            <div class="producthot-box">
                                <h3>
                                    <a href="{{ $productBase }}/{{ $i['url'] ?? '' }}" class="producthot-item__name text-line-2" title="{{ $i['name'] ?? '' }}">
                                        {{ $i['name'] ?? '' }}
                                    </a>
                                </h3>
                                <div class="c10"></div>
                                <div class="producthot-item__intro text-line-2">{!! strip_tags((string)($i['intro'] ?? '')) !!}</div>
                                <div class="producthot__price">
                                    <span class="producthot__price-old">{{ $pricekmOut }}</span>
                                    <span class="producthot__price-current">{{ $priceOut }}</span>
                                </div>
                            </div>
                            <div class="c10"></div>
                            {!! $sale !!}
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="c20"></div>
                @if(($pager['pages'] ?? 0) > 1)
                <div class="paging pagination">
                    @php
                        $qs = $pager['query'] ?? [];
                        $mk = function (int $p) use ($pager, $qs) {
                            $q = $qs;
                            if ($p > 1) { $q['page'] = $p; } else { unset($q['page']); }
                            return $pager['base'] . ($q ? '?' . http_build_query($q) : '');
                        };
                        $cur = (int)($pager['current'] ?? 1);
                        $pages = (int)($pager['pages'] ?? 1);
                    @endphp
                    @if($cur > 1)
                        <a href="{{ $mk($cur - 1) }}" class="page"><i class="fa fa-angle-left"></i></a>
                    @else
                        <a href="#" class="page disabled"><i class="fa fa-angle-left"></i></a>
                    @endif
                    @for($p = 1; $p <= $pages; $p++)
                        @if($p === $cur)
                            <a class="clicked pagination-item__clicked">&nbsp;<span>{{ $p }}</span>&nbsp;</a>
                        @else
                            <a href="{{ $mk($p) }}" class="page pagination-item">&nbsp;<span>{{ $p }}</span>&nbsp;</a>
                        @endif
                    @endfor
                    @if($cur < $pages)
                        <a href="{{ $mk($cur + 1) }}" class="page"><i class="fa fa-angle-right"></i></a>
                    @else
                        <a href="#" class="page disabled"><i class="fa fa-angle-right"></i></a>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
