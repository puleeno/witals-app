<?php

declare(strict_types=1);

namespace Modules\News\Providers;

use Witals\Framework\Support\ServiceProvider;

class NewsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Listing tin tức do PagesController catch-all đảm nhiệm
        // (/{alias}, /{alias}/, /{alias}/page-{N}[ /] → data_type 'news'),
        // để đồng nhất markup live. Route /tin-tuc cũ (NewsController) đã bỏ.
    }
}