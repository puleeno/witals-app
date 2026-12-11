<?php

declare(strict_types=1);

namespace Modules\Product\Providers;

use Witals\Framework\Support\ServiceProvider;
use App\Http\Routing\Contracts\RouterInterface;
use Modules\Product\Controllers\ProductController;

class ProductServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $router = $this->app->make(RouterInterface::class);
        // {id}: loại page-N (listing trang N đi qua route /{alias}/page-{N} của Pages).
        $router->get('/san-pham/{id:(?!page-\d+$)[^/]+}', [ProductController::class, 'show']);
    }
}