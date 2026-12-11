<?php

declare(strict_types=1);

namespace Modules\Flashsale\Providers;

use App\Http\Routing\Contracts\RouterInterface;
use Modules\Flashsale\Controllers\FlashsaleController;
use Witals\Framework\Support\ServiceProvider;

class FlashsaleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Route listing /flashsale( /) + /flashsale/page-{N} đã đi qua
        // PagesController (category 1, data_type=product) — không đăng ký route riêng.
    }
}