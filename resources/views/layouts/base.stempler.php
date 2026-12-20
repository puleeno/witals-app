<!doctype html>
{!! '<html lang="vi" xmlns="http://www.w3.org/1999/xhtml"  xml:lang="vi">' . "\n" !!}
    <head>

        <meta charset="utf-8"/>
        <title>{{ $page_title }}</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=2.0, user-scalable=yes"/>
		
        <meta name="theme-color" content="#0099ff"/>
        {!! '<meta http-equiv="Content-Language" content="VN" />' . "\n" !!}
        {!! '<meta name="description" content="' . $page_description . '" />' . "\n" !!}
        {!! '<meta name="keywords" content="' . $page_keywords . '" />' . "\n" !!}
        <meta property="og:url" name="og:url" content="{{ $page_url }}" data-app/>
        <meta property="og:type" name="og:type" content="website" data-app/>
        <meta property="og:description" name="og:description" content="{{ $page_description }}" data-app/>
        <meta property="og:title" name="og:title" content="{{ $page_title }}" data-app/>

        {!! '<meta property="og:image" name="og:image" content="' . $page_image . '" data-app>' . "\n" !!}
        {!! '<meta property="og:image:alt" name="og:image:alt" content="' . $page_image . '" data-app>' . "\n" !!}
        {!! ($canonicalTag ?? '') . "\n" !!}

        {!! '<link href="/favicon.ico" rel="shortcut icon" />' . "\n" !!}

		<link rel="stylesheet" type="text/css" href="/css/font.css"/>
		        <link rel="stylesheet" type="text/css" href="/css/style.css"/>
        <link rel="stylesheet" type="text/css" href="/css/grid.css"/>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.1/jquery.min.js"></script>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/Swiper/4.5.1/js/swiper.min.js"></script>           
        <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/Swiper/4.5.1/css/swiper.css"/>

        <script src="/js/script.js"></script>
		
		<h1 visibility: hidden>{{ $page_title }} </h1>
		
		
        {!! '<meta name="google-site-verification" content="FJcGLSZ1OJz6qFvThvfh2UFjN74mWSCEBIVPKfZKPXg" />' . "\r\n" !!}



<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '2094028397704213');
fbq('track', 'PageView');
</script>
{!! '<noscript><img height="1" width="1" style="display:none"' . "\r\n" . 'src="https://www.facebook.com/tr?id=2094028397704213&ev=PageView&noscript=1"' . "\r\n" . '/></noscript>' . "\r\n" !!}
<!-- End Meta Pixel Code -->

        {!! ($meta_content ?? '') . "\n" !!}


    </head>
    <body>

        {!! '<meta name="google-site-verification" content="FJcGLSZ1OJz6qFvThvfh2UFjN74mWSCEBIVPKfZKPXg" />' . "\r\n" !!}
{!! '</script>' . "\r\n" !!}
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-52ZXJ3V');</script>
<!-- End Google Tag Manager -->
{!! '<meta name=\'dmca-site-verification\' content=\'dDBnaGR3NUJ1ckpWS3U2Ynk4dnRpQT090\' />' . "\r\n" !!}
<meta name="p:domain_verify" content="62bca82d1e89a0809a8ea93de8853b7d"/>

        {!! ($bodypage ?? '') . "\n" !!}
		
{!! ($admin_bar ?? '') . "\n" !!}
        <div id="page">

            <div class="header-search topheader hide-on-pad hide-on-tab">
                <div class="grid">
                    <div class="flex-container">
                        <div class="cell-7-12 d-flex">

                            <div class="logo logo-pc">
                                {!! ($logo ?? '') . "\n" !!}
                            </div>


                            <div class="header__form">
                                <form id="searchform" method="get" action="/{{ $lang_dir ?? '' }}search/" class="header__search"> 
                                    <div class="header__search-input-wrap">
                                        {!! '<input class="header__search-input keysearch" type="text" name="qr" placeholder="Nhập để tìm kiếm sản phẩm" autocomplete="off">' . "\n" !!}
                                            <ul class="searchresult" style="display: none;"></ul>
                                    </div>
                                    <a class="btn-search" onclick="$('#searchform').submit(); return false;" href="#">
                                        <i class="fa fa-search" aria-hidden="true"></i>
                                    </a>
                                </form>
								<script src="{{ $dir_path ?? '' }}/js/autocomplete.js"></script>
                            </div>
                        </div>

                        <div class="cell-5-12 d-flex">
                            <a href="tel:{{ $hotline ?? '' }} " class="header-hotline">
                                Hotline:
                                {{ $hotline ?? '' }} 
                            </a>

                            <a href="/addcart/" class="headercart">
                                <div class="headercart__img">
                                    <i class="fas fa-shopping-cart"></i>
                                    <div class="headercart-notice countcart">{{ $quantity ?? '' }}</div>
                                </div>
                                Giỏ hàng
                            </a>
                        </div>

                    </div>
                </div>

            </div>

            <header class="header hide-on-pad hide-on-tab">

                <div class="grid">
                    <div class="menubar">
                        {!! $menubar ?? '' !!}
                    </div>
                </div>
            </header>


{!! '            <div class="content" style="background:#FFF">' . "\n" !!}
{!! $slideshow ?? '' !!}

{!! $content ?? '' !!}
<!-- footer -->

<footer class="footer">

    <div class="footer-main">
        <div class="grid">


            <div class="flex-container">

                <div class="cell-1-3 tab-cell-1-1">

                    <div class="footer-block">
                        <div class="footer-title footer-title-mobile menuboxfooter" rel="ct">
                            CÔNG TY TNHH THƯƠNG MẠI VÀ SẢN XUẤT XANHVINA
                        </div>

                        <ul>
	<li><span style="font-size:14px;"><strong>Đăng k&yacute; kinh doanh số</strong>:<strong> </strong>0110487876<span style="color:#e74c3c;"><strong>&nbsp;</strong></span><strong>- </strong>Sở KH&amp;ĐT TP&nbsp;H&agrave; Nội</span></li>
	<li><strong>Văn Ph&ograve;ng HN</strong>: Số 45, Thanh Liệt, Thanh Tr&igrave;, H&agrave; Nội</li>
	<li><strong>S&agrave;i G&ograve;n:&nbsp;</strong>618, Trần Đại Nghĩa, Phường T&acirc;n Tạo A, Quận B&igrave;nh T&acirc;n, TP Hồ Ch&iacute; Minh</li>
	<li><span style="font-size:14px;"><strong>Trụ sở ch&iacute;nh</strong>:&nbsp;</span>Nh&agrave; số 4, Th&ocirc;n Thượng, X&atilde; B&igrave;nh Minh, TP H&agrave; Nội, Việt Nam</li>
	<li><span style="font-size: 14px;"><b>Xưởng sản xuất: </b>Nh&agrave; số 2 Ng&otilde; 4 Cẩm Kh&ecirc;, Ph&uacute; Thọ</span></li>
	<li><span style="font-size:14px;"><strong>Hotline:&nbsp;</strong>0898.596.933 &nbsp;- 0971.048.490</span></li>
	<li><span style="font-size:14px;"><strong>Email:</strong> info.xanhvina{{ '@' }}gmail.com</span></li>
</ul>



                    </div>


                    <div class="c10"></div>

                </div>

                <div class="cell-2-3 tab-cell-1-1">

                    <div class="flex-container">

                        <div class="cell-2-12 tab-cell-1-1">

                            <div class="footer-block">

                                


















<div class="footer-title hide-on-tab ">  Sản phẩm  </div>
<div class="footer-title footer-title-mobile hide-on-pc hide-on-pad " rel="15">  Sản phẩm </div>

<div class="c5 hide-on-tab"></div>

<ul class="menuboxfooter" id="boxcol15">
    <li><a href="/cay-gia/"> <i class="fa fa-angle-right"></i> Cây giả</a></li>
    <li><a href="/co-la-reu-gia/"> <i class="fa fa-angle-right"></i> Cỏ, lá, rêu giả</a></li>
    <li><a href="/hoa-gia/"> <i class="fa fa-angle-right"></i> Hoa Giả</a></li>
    <li><a href="/chau-cay-canh/"> <i class="fa fa-angle-right"></i> Chậu cây cảnh</a></li>
</ul>
<div class="c10"></div>






                                <div class="c10"></div>

                            </div>

                        </div>

                        <div class="cell-3-12 tab-cell-1-1">

                            <div class="footer-block">

                                


















<div class="footer-title hide-on-tab ">  Thi công tiểu cảnh  </div>
<div class="footer-title footer-title-mobile hide-on-pc hide-on-pad " rel="80">  Thi công tiểu cảnh </div>

<div class="c5 hide-on-tab"></div>

<ul class="menuboxfooter" id="boxcol80">
    <li><a href="/tuong-cay-gia/"> <i class="fa fa-angle-right"></i> Tường cây giả</a></li>
    <li><a href="/tieu-canh-cay-gia/"> <i class="fa fa-angle-right"></i> Tiểu cảnh cây giả</a></li>
    <li><a href="/buc-cay-gia/"> <i class="fa fa-angle-right"></i> Bồn Cây Giả, Bục Cây Giả</a></li>
    <li><a href="/tuong-hoa-gia/"> <i class="fa fa-angle-right"></i> Tường Hoa Giả</a></li>
</ul>
<div class="c10"></div>






                                <div class="c10"></div>

                            </div>

                        </div>

                        <div class="cell-3-12 tab-cell-1-1">

                            <div class="footer-block">

                                


















<div class="footer-title hide-on-tab ">  Điều khoản chính sách  </div>
<div class="footer-title footer-title-mobile hide-on-pc hide-on-pad " rel="81">  Điều khoản chính sách </div>

<div class="c5 hide-on-tab"></div>

<ul class="menuboxfooter" id="boxcol81">
    <li><a href="/chinh-sach-thanh-toan/"> <i class="fa fa-angle-right"></i> Chính sách thanh toán</a></li>
    <li><a href="/chinh-sach-doi-tra/"> <i class="fa fa-angle-right"></i> Chính sách đổi trả</a></li>
    <li><a href="/chinh-sach-giao-hang/"> <i class="fa fa-angle-right"></i> Chính sách giao hàng</a></li>
    <li><a href="/chinh-sach-bao-mat-thong-tin-khach-hang/"> <i class="fa fa-angle-right"></i> Chính sách bảo mật</a></li>
    <li><a href="/chinh-sach-kiem-hang/"> <i class="fa fa-angle-right"></i> Chính sách kiểm hàng</a></li>
    <li><a href="/chinh-sach-bao-hanh/"> <i class="fa fa-angle-right"></i> Chính sách bảo hành</a></li>
    <li><a href="/dieu-khoan-su-dung/"> <i class="fa fa-angle-right"></i> Điều khoản sử dụng</a></li>
</ul>
<div class="c10"></div>






                                <div class="c10"></div>



                            </div>

                        </div>

                        <div class="cell-4-12 tab-cell-1-1">

                            <div class="footer-block">
                                <div class="footer-title footer-title-mobile menuboxfooter" rel="ct">
                                    Theo dõi chúng tôi
                                </div>
                                <ul class="footer-social">

                                    <li class="facebook  hvr-float">
                                        <a href="https://www.facebook.com/congtyxanhvina" class="footer-social__item" target="_blank">
                                            <i class="fab fa-facebook-f"></i>
                                        </a>
                                    </li>
                                    <li class="youtube  hvr-float">
                                        <a href="https://www.youtube.com/{{ '@' }}xanhvina" class="footer-social__item" target="_blank">
                                            <i class="fab fa-youtube"></i>
                                        </a>
                                    </li>

                                    <li class="instagram  hvr-float">
                                        <a href="" class="footer-social__item" target="_blank">
                                            <i class="fab fa-twitter"></i>
                                        </a>
                                    </li>

                                    <li class="instagram  hvr-float">
                                        <a href="" class="footer-social__item" target="_blank">
                                            <i class="fab fa-instagram"></i>
                                        </a>
                                    </li>

                                </ul>
                            </div>

                            <div class="c10"></div>
                            <a href='http://online.gov.vn/Home/WebDetails/110267' target="_blank">
                                {!! '<img src=\'/images/tbbct200.png\' width="150" />' . "\n" !!}
                            </a>
                            {!! '<a href="//www.dmca.com/Protection/Status.aspx?ID=c7be7d6d-8177-4cc6-bf6c-eb43d005e06e"
                                title="DMCA.com Protection Status" class="dmca-badge">' . "\n" !!}
                                {!! '<img src="https://images.dmca.com/Badges/dmca_protected_sml_120n.png?ID=c7be7d6d-8177-4cc6-bf6c-eb43d005e06e"
                                    alt="DMCA.com Protection Status" />' !!}{!! '</a>' . "\n" !!}
                            <script src="https://images.dmca.com/Badges/DMCABadgeHelper.min.js"> </script>
                            <div class="c10"></div>
							
							<!--
                            {!! '<iframe
                                src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2Fcongtyxanhvina%2F&tabs=timeline&width=300&height=135&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true&appId=119722755203098"
                                width="300" height="135" style="border:none;overflow:hidden" scrolling="no"
                                frameborder="0" allowfullscreen="true"
                                allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share">' !!}{!! '</iframe>' . "\n" !!}
								
							-->	

                        </div>


                    </div>



                </div>

            </div>




            <div class="c20"></div>


        </div>
    </div>


</footer>
<div class="footer-copyright">
    <div class="grid">
        <div class="flex-container">
            <div class="cell-1-4">
                <div class="txt-copy">{{ $copyright ?? '' }} </div>
            </div>
        </div>
    </div>
</div>

<!-- end footer -->









<div id="popupDangKy" class="modal-box">
    <a href="#" class="js-modal-close close btn-close"> [×] </a>
    <div class="modal-body">

        <div class="dangky">

            <div style="padding:20px; border-radius:10px; min-height:320px; ">


                {!! '<form action="/index4.php?page=contact&lang=" method="post" id="regform"
                    data-alert="Bạn cần nhập đủ thông tin vào những trường màu đỏ" data-captcha="Mã captcha không đúng"
                    data-success="Thông tin liên hệ đã được gửi thành công !" data-redirect="/contact-success/">' . "\n" !!}

                    {!! '<input type="hidden" name="code" value="save" />' . "\n" !!}

                    <div class="form-title"> Tư vấn </div>
                    <div class="c10"></div>
                    <div class="form-label" style="text-align:center;"><i> Chúng tôi sẽ liên hệ với bạn trong thời gian
                            sớm nhất </i> </div>
                    <div class="c10"></div>
                    <div class="c20"></div>

                    {!! '<input name="yourname" type="text" class="txt-contact notNull" placeholder="Họ tên (*)"
                        id="yourname" />' . "\n" !!}
                    <div class="c10"></div>

                    {!! '<input name="phone" type="text" class="txt-contact notNull" placeholder="Điện thoại (*)" />' . "\n" !!}
                    <div class="c10"></div>
                    {!! '<input name="address" type="text" class="txt-contact " placeholder="Địa chỉ" />' . "\n" !!}
                    <div class="c10"></div>

                    <select name="other_request" type="text" class="txt-contact">
                        <option value=""> Chọn hình thức tư vấn </option>
                        <option value="Tư vấn mua hàng"> Tư vấn mua hàng </option>
                        <option value="Tìm đại lý, cửa hàng gần nhất">Tìm đại lý, cửa hàng gần nhất </option>

                    </select>
                    <div class="c10"></div>

                    <div style="position:relative;">
                        {!! '<input class="newsletter newsletter_b notNull" placeholder="Enter Captcha" name="sercurity" />' . "\n" !!}
                        {!! '<img src="/lib/imagesercurity.php?recaptcha=n" name="imgCaptcha" align="absmiddle"
                            class="imgCaptcha newsletter-capt-img"
                            style="height: 35px; position: absolute; top: 0px; right: 0px; " />' . "\n" !!}

                    </div>


                    <div class="c20"></div>
                    {!! '<input name="input" type="button" onClick="$(\'#regform\').submit()" class="btn-send"
                        value="Gửi liên hệ" />' . "\n" !!}
                    <div class="c5"></div>
                    <div class="msgbox" style="font-size: 20px; text-align:center;"> </div>
                {!! '</form>' . "\n" !!}


            </div>

        </div>


    </div>
</div>

<script>
    $(function () {

        var appendthis = ("<div class='modal-overlay js-modal-close'></div>");

        $('a[data-modal-id]').click(function (e) {
            e.preventDefault();
            $("body").append(appendthis);
            $(".modal-overlay").fadeTo(500, 0.7);
            var modalBox = $(this).attr('data-modal-id');
            $('#' + modalBox).fadeIn($(this).data());
        });

        $(".js-modal-close, .modal-overlay").click(function () {
            $(".modal-box, .modal-overlay").fadeOut(500, function () {
                $(".modal-overlay").remove();
            });
            return false;
        });

        $(window).resize(function () {
            $(".modal-box").css({
                top: ($(window).height() - $(".modal-box").outerHeight()) / 2 - 80,
                left: ($(window).width() - $(".modal-box").outerWidth()) / 2
            });
        });
        $(window).resize();
    });
</script>


{!! '</div>' . "\n" !!}
</div>






{!! '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/themes/base/jquery-ui.min.css"
    referrerpolicy="no-referrer" />' . "\n" !!}
{!! '<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/jquery-ui.min.js"
    referrerpolicy="no-referrer">' !!}{!! '</script>' . "\n" !!}


<script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>
{!! '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.css" />' . "\n" !!}

{!! '<link rel="stylesheet" type="text/css" href="/css/fontawesome-5.12.1/css/all.min.css" />' . "\n" !!}

{!! '<script src="https://cdnjs.cloudflare.com/ajax/libs/jQuery.mmenu/4.7.5/js/jquery.mmenu.min.all.min.js"
    crossorigin="anonymous" referrerpolicy="no-referrer">' !!}{!! '</script>' . "\n" !!}
{!! '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jQuery.mmenu/4.7.5/css/jquery.mmenu.all.min.css"
    crossorigin="anonymous" referrerpolicy="no-referrer" />' . "\n" !!}


<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.3.0/jquery.form.min.js"></script>

{!! '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/hover.css/2.3.1/css/hover.css"
    crossorigin="anonymous" referrerpolicy="no-referrer" />' . "\n" !!}



<div id="button-btt">
    <a href="#"><i class="fa fa-chevron-up"></i> </a>
</div>


<script>
    function check_newsletter() {
        ok = true;
        $('#newsletterForm .error').removeClass('error');
        $('#newsletterForm .notNull').each(function () {
            if ($(this).val() == '') {
                $(this).addClass('error');
                ok = false;
            }
        }
        );
        return ok;
    }

    $(function () {
        $('.countcart').html('(0)');
    });
</script>














<nav id="menu">

    {!! ($menuMobile ?? '') . "\n" !!}
</nav>
















{!! '<script type=\'text/javascript\'
    src=\'https://platform-api.sharethis.com/js/sharethis.js#property=648acdfc93018600124e74fc&product=inline-share-buttons\'
    async=\'async\'>' !!}{!! '</script>' . "\n" !!}


{!! '<link rel="stylesheet" href="/css/widget-call-left.css" />' . "\n" !!}
<div class="widget_wbt_call_now_widget">
    <div class="float-icon-hotline">
        <ul>
            <li class="hotline_float_icon"><a id="messengerButton" href="tel:{{ $hotline ?? '' }} ">{!! '<i
                        class="fa fa-hotline animated infinite tada">' !!}{!! '</i>' !!}<span>Hotline: {{ $hotline ?? '' }} </span></a></li>
            <li class="hotline_float_icon"><a id="messengerButton" href="//zalo.me/0898596933" target="_blank">{!! '<i
                        class="fa fa-zalo animated infinite tada">' !!}{!! '</i>' !!}<span>Nhắn tin qua Zalo</span></a></li>
            <li class="hotline_float_icon"><a id="messengerButton" href="//m.me/565240863840888" target="_blank">{!! '<i
                        class="fa fa-messenger animated infinite tada">' !!}{!! '</i>' !!}<span>Nhắn tin qua Facebook</span></a></li>


        </ul>
    </div>
</div>



</body>



<!----
☺☺☺ Design by Minh Nguyen. Email nguyensyminh{{ '@' }}gmail.com - Hotline : 0968 67 55 68 ☺☺☺
---->

{!! '</html>' !!}