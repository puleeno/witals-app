<!--
 START BLOCK : news 
<div class="servicehome-wrapper" style="background-color: #3b3b3b0a;">
    <div class="c50"></div>

    <div class="grid">

        <div class="homecat-title homecat-title__service">
            <a href=""></a>
        </div>


        <div class="c30"></div>


        <div class="swiper-container slider-homenews">
            <div class="swiper-wrapper">
                
               START BLOCK : news_item 
                <div class="swiper-slide">
                    <div class="service-item">
                        <a href="" class="">
                            
                        </a>
                        <div class="service-item__content">
                            <h3 class="service-item__name"> 
                                <a href="" class="text-line-2">
                                    
                                </a>
                            </h3>

                            <div class="text-line-3">
                                
                            </div>
                        </div>
                    </div>
                </div>
                END BLOCK : news_item 
                

            </div>
            <div class="service-button-next"><i class="fas fa-chevron-right"></i></div>
            <div class="service-button-prev"><i class="fas fa-chevron-left"></i></div>
        </div>

        <div class="c30"></div>
    </div>
    <div class="c50"></div>
</div>


<script>

    $(function () {
        var slide_homenews = new Swiper(".slider-homenews", {
            loop: true,
            slidesPerView: 4,
            spaceBetween: 20,
            autoplay: {
                delay: 3000,
            },
            pagination: {
                clickable: true,
            },
            navigation: {
                nextEl: '.service-button-next',
                prevEl: '.service-button-next'
            },
            breakpoints: {
                320: {
                    slidesPerView: 1,
                    spaceBetween: 20
                },
                768: {
                    slidesPerView: 2.5,
                    spaceBetween: 30
                },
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

<!--
<div style="background: #1c4d99;">
    {!! '<div class="grid" >' . "\n" !!}
        











<ul class="menufooter">
</ul>











    {!! '</div>' . "\n" !!}
</div>

<a class="js-open-modal  dang-ky-tu-van hide-on-tab" data-modal-id="popupDangKy" href="#">
    {!! '<img src="/images/dang-ky-tu-van.gif" width="150"  > ' . "\n" !!}

</a>

-->

