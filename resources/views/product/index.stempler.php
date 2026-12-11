@php
$menu = $menu ?? [];
$cat = $cat ?? null;
$dir = (string)($dir_path ?? '');
$catImage = $cat && !empty($cat['image']) ? $dir . '/' . ltrim((string)$cat['image'], '/') : '/uploaded/pic-cat/pic-default.jpg';
$catName = $cat['name'] ?? 'Sản phẩm';
$catUrl = $cat['url'] ?? '';

$cardsHtml = $cardsHtml ?? '';
$pagingHtml = $pagingHtml ?? '';
$ldJson = $ldJson ?? '';

$showMenuleft = $showMenuleft ?? false;
$menuleftHtml = $menuleftHtml ?? "\n";
$sortByHtml = $sortByHtml ?? '';
@endphp

<div class="img-poster" style="position:relative">
    <a class="hide-on-tab" href=""><img src="{{ $catImage }}" alt="" style="width:100%"/></a>
</div>
<div class="c"></div>
<div class="crumb"><div class="grid"><a href="/">Trang chủ</a> <i class="fa fa-angle-right"></i> {!! $crumbPath ?? '<a href="/san-pham/">Sản phẩm</a>' !!}</div><div class="c5"></div></div>
<div class="c10"></div>


{!! $ldJson !!}


<div class="flashsale-wrapper">
    <div class="grid">
        <div class="text-center"><div style="padding:10px 0px"></div></div>
        <div class="flex-container">
            <div class="cell-1-4 hide-on-tab">
                





















{!! $menuleftHtml !!}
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
                <div class="flex-container">
                    <div class="cell-2-3 tab-cell-1-1">
                        <h2 class="title-page">{{ $catName }}</h2>
                    </div>

                    <div class="cell-1-3 tab-cell-1-1">
                        {!! $sortByHtml !!}


                        <script>
                            $("#sortBy").change(function () {
                                $("#sort_type").val($(this).val());
                            });
                        </script>
                    </div>
                </div>

                <div class="c30"></div>
                <div class="flex-container">
{!! $cardsHtml !!}
                </div>
                <div class="c30"></div>

                {!! $pagingHtml !!}
            </div>
        </div>
    </div>
</div>
