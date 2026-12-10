<?php

namespace Modules\Sales\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class SalesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // View dosyalarını yükle (Örn: sales::offers.index)
        $this->loadViewsFrom(__DIR__ . '/../../resources', 'sales');

        // Varsa migration dosyalarını yükle
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Rotaları yükle
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        $routePath = __DIR__ . '/../../routes/web.php';
        
        Route::middleware(['web', 'auth', 'verified', 'active_user'])
            ->prefix('admin')
            ->name('admin.')
            ->group($routePath);
    }
}