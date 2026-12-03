<div>
<div class="swiper-container" id="slide_home">
    <div class="homeslide-next">  </div>
    <div class="homeslide-prev">  </div>
    <div class="swiper-wrapper"> 
@foreach(($slides ?? []) as $s)
        <div class="swiper-slide" style="position:relative; overflow: hidden;">
            <img src="{{ $s['image'] ?? '' }}" alt="{{ $s['name'] ?? '' }}" width="100%" style="display:block"/>
            <!--
            <div class="grid " style="position:relative; z-index: 9;  ">
                <div class="slide-home-item">
                    <h2>{{ $s['name'] ?? '' }}</h2>
                    <div class="c10"></div>
                    <div class="slide-home-desc">
                        {!! ($s['comment'] ?? '') . "\n" !!}
                    </div>
                    <div class="c10"></div>
                </div>
                
                <a class="slide-detail " href="{{ $s['link'] ?? '' }}" target="{{ $s['target'] ?? '' }}">Xem chi tiết</a>
                
            </div>
            
            <div class="c"></div>
            <div class="item-overlay"></div>
            -->
        </div>
@endforeach
    </div>
    <div class="c"></div> 
</div>


<div class="c"></div>
<script>
    $(function () {
        var swiper_slide_home = new Swiper('#slide_home', {
            loop: true,
            slidesPerView: 1,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
            },
            spaceBetween: 0,
            navigation: {
                nextEl: '.homeslide-prev',
                prevEl: '.homeslide-next',
            },
            speed: 500,
            spaceBetween: 0,
        });

        $('#slide_home').on('mouseover', function () {
            swiper_slide_home.autoplay.stop();
        });
        $('#slide_home').on('mouseout', function () {
            swiper_slide_home.autoplay.start();
        });

    });
</script>

</div>
