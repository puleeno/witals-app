<div class="servicehome-wrapper" style="background-color: #3b3b3b0a;">
    <div class="c50"></div>

    <div class="grid">

        <h2 class="homecat-title homecat-title__service">
            <a href="{{ $url }}">{{ $label }}</a>
        </h2>


        <div class="c30"></div>

    </div>
    <div class="swiper-container slider-homenews">
        <div class="swiper-wrapper">
            {!! $slidesHtml !!}
        </div>
        <div class="service-button-next"><i class="fas fa-chevron-right"></i></div>
        <div class="service-button-prev"><i class="fas fa-chevron-left"></i></div>
    </div>

    <div class="c30"></div>
    <div class="c50"></div>
</div>
<script>


    $(function () {

        var slide_homenews = new Swiper(".slider-homenews", {

            loop: true,
            slidesPerView: 4,
            spaceBetween: 20,

            autoplay: {
                delay: 2000,
            },
            pagination: {

                clickable: true,
            },
            navigation: {
                nextEl: '.service-button-next',
                prevEl: '.service-button-next'
            },
            breakpoints: {
                // when window width is >= 320px
                320: {
                    slidesPerView: 1,
                    spaceBetween: 20
                },
                // when window width is >= 480px
                768: {
                    slidesPerView: 2.5,
                    spaceBetween: 30
                },
                // when window width is >= 640px
                1040: {
                    slidesPerView: 3,
                    spaceBetween: 40
                },
                1600: {
                    slidesPerView: 4,
                    spaceBetween: 20
                }
            }
        });

    });

</script>


