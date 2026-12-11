<div class="flashsale-wrapper">
    <div class="c50"></div>

    <div class="grid">

        <div class="homecat-title">

            <div class="flashsale-header">
                {!! '<img class="flas-sales" src="' . $icon . '" width="80" alt="">' . "\n" !!}
                <h2><a href="{{ $url }}">{{ $label }}</a></h2>
                <div class="flashsale-timer">
                    <div class="countdown"></div> <!-- để rỗng, JS sẽ điền -->
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const countdownElements = document.querySelectorAll('.countdown');
                    const now = Date.now();

                    // Lấy endTime đã lưu hoặc tạo mới 4 tiếng từ bây giờ
                    let endTime = localStorage.getItem('flashsale_endTime');
                    if (!endTime) {
                        endTime = now + 4 * 60 * 60 * 1000; // 4 tiếng
                        localStorage.setItem('flashsale_endTime', endTime);
                    } else {
                        endTime = parseInt(endTime);
                    }

                    countdownElements.forEach((el, index) => {
                        if (index === 0) {
                            function updateCountdown() {
                                const current = Date.now();
                                const distance = endTime - current;

                                if (distance < 0) {
                                    endTime = Date.now() + 4 * 60 * 60 * 1000;
                                    localStorage.setItem('flashsale_endTime', endTime);
                                } else {
                                    const hours = String(Math.floor(distance / (1000 * 60 * 60))).padStart(2, '0');
                                    const minutes = String(Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60))).padStart(2, '0');
                                    const seconds = String(Math.floor((distance % (1000 * 60)) / 1000)).padStart(2, '0');
                                    el.innerHTML = hours + ":" + minutes + ":" + seconds;
                                }
                            }
                            updateCountdown(); // Cập nhật ngay khi load trang
                            const timer = setInterval(updateCountdown, 1000);
                        } else {
                            // Ẩn countdown những phần tử sau
                            el.style.display = 'none';
                        }
                    });
                });
            </script>
        </div>
        <div class="c30"></div>
        <div class="flex-container">

            {!! $cardsHtml !!}


        </div>
        <div class="c30"></div>
        <div class="text-center">
            <a href="{{ $url }}" class="btn-seeall"> Xem Tất cả</a>
        </div>
        <div class="c30"></div>
    </div>

    <div class="c20"></div>
</div>

