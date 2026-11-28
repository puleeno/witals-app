<?php

declare(strict_types=1);

namespace Modules\BannerSlider\Providers;

use App\Http\Routing\Contracts\RouterInterface;
use Modules\BannerSlider\Controllers\BannerSliderController;
use Witals\Framework\Support\ServiceProvider;

class BannerSliderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $router = $this->app->make(RouterInterface::class);
        $c = BannerSliderController::class;

        $router->get('/dashboard/banner-slider', [$c, 'index']);
        $router->get('/dashboard/banner-slider/create', [$c, 'create']);
        $router->post('/dashboard/banner-slider', [$c, 'store']);
        // The edit form posts to .../store for new rows; without this exact
        // route the request falls through to the generic
        // POST /dashboard/{module}/{id} → ModuleCrudController::update().
        $router->post('/dashboard/banner-slider/store', [$c, 'store']);
        $router->get('/dashboard/banner-slider/edit/{id}', [$c, 'edit']);
        $router->post('/dashboard/banner-slider/update/{id}', [$c, 'update']);
        $router->post('/dashboard/banner-slider/delete/{id}', [$c, 'destroy']);
        $router->post('/dashboard/banner-slider/toggle/{id}', [$c, 'toggle']);
    }
}