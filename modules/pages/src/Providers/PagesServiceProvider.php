<?php

declare(strict_types=1);

namespace Modules\Pages\Providers;

use Witals\Framework\Support\ServiceProvider;

/**
 * Catch-all routes (/{alias}, /{alias}/page-{N}, /{cat}/{slug}, fallback)
 * đã chuyển sang module rewrite-url (modules/rewrite-url): object URL của
 * category/product/news phân giải ở tier 2, format của data type ở tier 3,
 * 404 ở tier 4. Các action show/showPage/showDetail của PagesController vẫn
 * được rewrite-url gọi làm handler — markup đầu ra không đổi.
 */
class PagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
    }
}
