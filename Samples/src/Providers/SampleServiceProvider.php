<?php

namespace Modules\Samples\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class SampleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Modül modelleri tarihsel olarak App\\Models namespace'inde tutuluyor.
        // Ana uygulama/Sales ilişkileri bu sınıfları kullanmaya devam edebilsin diye
        // provider yüklenirken modül içindeki model dosyalarını güvenli biçimde yükleriz.
        $legacyModels = [
            'Sample', 'SampleAnalysis', 'SampleDisposal', 'SamplePreparation',
            'SampleTransaction', 'SampleTransfer', 'StorageLocation',
        ];
        foreach ($legacyModels as $model) {
            $class = "App\\Models\\{$model}";
            $file = __DIR__ . "/../Models/{$model}.php";
            if (!class_exists($class, false) && is_file($file)) {
                require_once $file;
            }
        }

        // Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Views (Ana projede 'samples::' olarak çağırılacak)
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'samples');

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