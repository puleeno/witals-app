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
        $router = $this->app->make(RouterInterface::class);
        $router->get('/flashsale', [FlashsaleController::class, 'index']);
        $router->get('/flashsale/', [FlashsaleController::class, 'index']);
    }
}