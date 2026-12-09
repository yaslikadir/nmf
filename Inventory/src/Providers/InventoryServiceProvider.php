<?php

namespace Modules\Inventory\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Eski ana uygulama ekranları App\\Models\\Definition kullansa da
        // Definition artık Inventory modülü içinde tutulur.
        foreach ([
            'Definition' => \Modules\Inventory\Models\Definition::class,
            'Material' => \Modules\Inventory\Models\Material::class,
            'Inventory' => \Modules\Inventory\Models\Inventory::class,
            'InventoryCategory' => \Modules\Inventory\Models\InventoryCategory::class,
            'StockMovement' => \Modules\Inventory\Models\StockMovement::class,
            'Device' => \Modules\Inventory\Models\Device::class,
        ] as $legacy => $moduleClass) {
            $legacyClass = 'App\\Models\\' . $legacy;
            if (!class_exists($legacyClass)) {
                class_alias($moduleClass, $legacyClass);
            }
        }
    }

    public function boot(): void
    {
        // Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Views (Ana projede 'inventory::' olarak çağırılacak)
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'inventory');

        // Routes
        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        Route::middleware(['web', 'auth', 'verified', 'active_user'])
            ->prefix('admin')
            ->name('admin.')
            ->group(__DIR__ . '/../../routes/web.php');
    }
}