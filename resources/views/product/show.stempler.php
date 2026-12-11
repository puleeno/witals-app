<div class="c"></div>
<div class="crumb"><div class="grid"><a href="/">Trang chủ</a> <i class="fa fa-angle-right"></i> {!! $crumbPath ?? '<a href="/san-pham/">Sản phẩm</a>' !!}</div><div class="c5"></div></div>
<div class="c10"></div>



{!! $ldJson !!}

<div class="product-wrapper">
    <div class="grid">
        <div class="flex-container flex-space-between">
            <div class="cell-5-12 tab-cell-1-1">
                <div class="swiper-container gallery-top">
                    <div class="swiper-wrapper">{!! $galleryTopHtml !!}
                    </div>
                    <div class="swiper-button-next swiper-button-black"></div>
                    <div class="swiper-button-prev swiper-button-black"></div>
                </div>

                <div class="c10"></div>
                <div class="swiper-container gallery-thumbs-pro">
                    <div class="swiper-wrapper">{!! $galleryThumbsHtml !!}
                    </div>
                </div>

                <div class="c10"></div>

                <script>
                    var swiper = new Swiper(".gallery-thumbs-pro", {
                        spaceBetween: 15,
                        slidesPerView: 5,
                        freeMode: true,
                        watchSlidesProgress: true,
                        autoplay: true,
                    });
                    var swiper2 = new Swiper(".gallery-top", {
                        spaceBetween: 10,
                        loops: true,
                        slidesPerView: 1,
                        autoplay: {
                            delay: 2500,
                            disableOnInteraction: false,
                        },
                        autoHeight: true,
                        navigation: {
                            nextEl: ".swiper-button-next",
                            prevEl: ".swiper-button-prev",
                        },
                        thumbs: {
                            swiper: swiper,
                        },
                    });
                </script>

                <div class="c10"></div>
            </div>
            <div class="cell-7-12 tab-cell-1-1">
                <div style="font-size: 24px">
                    <strong>{{ $name }}</strong>
                </div>
                <div class="c5"></div>
                <div class="tinhtrang" style="float: left; margin-right: 20px">
                    SKU: <b>{{ $sku }}</b>
                </div>

                <div class="tinhtrang" style="float: left">
                    Thương hiệu: <b style="color: #5b8651">Xanhvina</b>
                </div>
                <div class="c10"></div>

                <div class="tinhtrang">Tình trạng: <b>Còn hàng</b></div>
                <div class="c10"></div>
                <div class="price">
                    <div class="pricekm-detail" id="pricekm">{{ $priceText }}</div>
                    <small>(Giá bán chưa bao gồm phí vận chuyển)</small>
                </div>
                <div class="c20"></div>
                <b style="float: left">Chọn mua:</b>
                <div class="c5"></div>
                <div class="product-ver size">{!! $chipsHtml !!}
                </div>{!! $accessoryHtml !!}
                <div class="c20"></div>
                <div class="number">
                    <span> <b>Số lượng :</b> </span>
                    <span class="minus">-</span>
                    {!! $qtyInputHtml !!}
                    <span class="plus">+</span>
                </div>
                <div class="attr_item-title">Mã giảm giá</div>
                <div class="c5"></div>

                {!! $voucherInputHtml !!}

                <div class="c10"></div>
                {!! $voucherSpanHtml !!}
                <div class="c10"></div>

                {!! $buttonsHtml !!}
                <p>
                    {!! $logoImgHtml !!}
                    <b style="color: #5b8651">Xanhvina</b> đảm bảo : 3 ngày trả hàng/hoàn tiền
                </p>

                <div class="c20"></div>
                {!! $introHtml !!}
                <div class="c10"></div>
            </div>

            {!! $cartHiddenHtml !!}

            <script>
                $("#voucher").change(function () {
                    $(".voucher_value").load(
                        "/index4.php?page=ajaxprovider&code=checkVoucher&idcat={{ $idcat }}&v=" +
                            $(this).val()
                    );
                    linkcart();
                });
                $(".buynow-btn").click(function () {
                    linkcart();
                });
                $(document).ready(function () {
                    // Lấy giá gốc sản phẩm
                    let basePrice = parseInt($("#pricekm").text().replace(/\D/g, "")) || 0;
                    $("#pricekm").data("base-price", basePrice);

                    // Bắt sự kiện khi check/uncheck tất cả checkbox mua thêm
                    $(".attr-item input[type=checkbox]").change(function () {
                        // Lấy lại giá gốc
                        let currentPrice = $("#pricekm").data("base-price");

                        // Lặp qua tất cả checkbox đang check, cộng giá vào
                        $(".attr-item input[type=checkbox]").each(function () {
                            if ($(this).is(":checked")) {
                                let accessoryPrice =
                                    parseInt($(this).val().replace(/\D/g, "")) || 0;
                                currentPrice += accessoryPrice;
                            }
                        });

                        // Hiển thị giá mới, format VNĐ
                        $("#pricekm").html(currentPrice.toLocaleString("vi-VN") + " đ");
                        linkcart();

                        // if (typeof linkcart === "function") {
                        //     console.log("linkcart đang được gọi");
                        //     linkcart();
                        // }
                    });
                });
                $(".product-ver-item").click(function () {
                    $(".product-ver-item").removeClass("choose-price");
                    $(this).addClass("choose-price");
                    $("#pricekm").html($(this).attr("data-price-format"));
                    linkcart();
                });

                $(".addcart-btn").click(function () {
                    linkcart();
                    var buy_now_url = $(this).attr("href");

                    $.get(buy_now_url, function () {
                        // Server đã add giỏ hàng xong, giờ update giao diện
                        $(".countcart").fadeTo("fast", 1);
                        $(".addcart-btn").html("Đã thêm vào giỏ hàng");
                        $(".addcart-btn").fadeTo("slow", 1);
                    });

                    return false; // Chặn chuyển hướng
                });

                function linkcart() {
                    var voucher = $("#voucher").val();
                    var link_to_cart =
                        $("#link_to_cart").val() +
                        "?qty=" +
                        $("#qty").val() +
                        "&voucher=" +
                        voucher;

                    $(".addcart-btn").attr("href", link_to_cart);
                    $(".buynow-btn").attr("href", link_to_cart);
                }

                $("#qty").change(function () {
                    linkcart();
                });

                $(function () {
                    $(".product-ver-item").first().addClass("choose-price");
                    /*
                    $( "#qty").spinner({          
                        stop:function(e,ui){
                        	
                        }
                    });
                    */
                    linkcart();
                });

                $(".minus").click(function () {
                    var $input = $(this).parent().find("input");
                    var count = parseInt($input.val()) - 1;
                    count = count < 1 ? 1 : count;
                    $input.val(count);
                    $input.change();
                    return false;
                });
                $(".plus").click(function () {
                    var $input = $(this).parent().find("input");
                    $input.val(parseInt($input.val()) + 1);
                    $input.change();
                    return false;
                });
            </script>

            <div class="cell-1-1">
                <div class="c30"></div>
                <div class="line-ww"></div>
                <div class="c30"></div>

                <div class="flex-container">
                    <div class="cell-3-4 tab-cell-1-1">
                        <div class="text0h" style="text-align: justify">
                            {!! $contentHtml !!}
                        </div>

                        <div class="sharethis-inline-share-buttons"></div>
                    </div>
                    <div class="cell-1-4 tab-cell-1-1">







<div class="c10"></div>






<div class="c10"></div>
</div>

                    <div class="c10"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="c50"></div>

    <div class="flashsale-wrapper" style="background-color: #00000018">
        <div class="c50"></div>

        <div class="grid">
            <div class="title-page">Sản phẩm tương tự</div>
            <div class="c20"></div>
            <div class="flex-container">
                <div class="c30"></div>
                <div class="flex-container">{!! $relatedHtml !!}                    <div class="cell-1-4 tab-cell-1-2"></div>
                    <div class="cell-1-4 tab-cell-1-2"></div>
                    <div class="cell-1-4 tab-cell-1-2"></div>
                </div>
            </div>
        </div>
        <div class="c20"></div>
        <div class="c30"></div>
    </div>

</div>
{!! $footerCommentHtml !!}

