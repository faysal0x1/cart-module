<?php
namespace App\Modules\Cart\Providers;

use App\Modules\Cart\Services\CartService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class CartModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CartService::class, fn() => new CartService());
        $this->app->alias(CartService::class, 'modules.cart.service');
    }

    public function boot(): void
    {
        $enabled = (bool) (Config::get('modules.cart.enabled', true));
        if (! $enabled) {
            return;
        }
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
