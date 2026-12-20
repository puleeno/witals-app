<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\ServiceProvider;
use App\Foundation\Modules\ModuleContext;
use App\Foundation\Auth\TokenStorage\PasetoV4TokenStorage;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Shared context/hook bus used by all modules to exchange data and
        // embed functionality into one another.
        $this->singleton(ModuleContext::class, static fn () => new ModuleContext());

        // Override framework token storage with a working PASETO v4.local implementation.
        $this->app->singleton(TokenStorageInterface::class, function ($app) {
            $key = env('PASETO_KEY', env('APP_KEY', '8cb7910154b335a41acdf89a196d7a7f92d2b8c67e09dff7964d6e382ba4d744'));
            if (str_starts_with((string) $key, 'base64:')) {
                $key = base64_decode(substr((string) $key, 7));
            }
            return new PasetoV4TokenStorage((string) $key);
        });
    }
}
