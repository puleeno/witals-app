{!! $crumbHtml !!}
<div class="c"></div>

<div class="img-poster" style="position:relative">







</div>




<div class="news-container">
    <div class="grid">
        <div class="flex-container">

            <div class="cell-3-4 tab-cell-1-1">

                <h2 class="catchild-title">
                    {{ $catName }}

                </h2>
                <div class="c3"></div>
                
                <div class="c5"></div>

                <div class="tocWrap">
                    <div class="longPageTOC TOCShowHide">
                        Xem nhanh
                    </div>
                    <div class="longPageNavigation"></div>
                </div>
                <script>
                    $(function () {
                        $(".tocContent").LongPageNavigation({longPageNavigationPosition: "longPageNavigation"});
                        $(".TOCShowHide").click(function () {
                            $(this).toggleClass('collapsed');
                            $(".longPageNavigation").slideToggle();
                        });
                    });

                </script>				

                <div class="tocContent">
                    
                </div>


                <div class="newslist-wrapper">
                    <div class="c20"></div>
                    <div class="newslist">
{!! $itemsHtml !!}

                    </div>

                    <div class="flex_center">
                        {!! $pagingBlock !!}

                    </div>
                </div>



            </div>

            <div class="cell-1-4-sp tab-cell-1-1">
                







<div class="c10"></div>






<div class="c10"></div>

            </div>
        </div>
    </div>
</div>









<!--
<div style="background: #1c4d99;">
    {!! '<div class="grid" >' !!}

        











<ul class="menufooter">
</ul>











    {!! '</div>' !!}

</div>

<a class="js-open-modal  dang-ky-tu-van hide-on-tab" data-modal-id="popupDangKy" href="#">
    {!! '<img src="/images/dang-ky-tu-van.gif" width="150"  >' !!} 

</a>

-->

