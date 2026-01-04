<?php

declare(strict_types=1);

namespace Modules\Audit;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Audit\Services\AuditService;

class AuditServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditService::class);

        // Merge configuration
        $this->mergeConfigFrom(__DIR__ . '/Config/audit.php', 'modules.audit');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutes();
        $this->loadMigrations();

        // Publish configuration
        $this->publishes([
            __DIR__ . '/Config/audit.php' => config_path('modules/audit.php'),
        ], 'audit-config');
    }

    /**
     * Load module routes.
     */
    protected function loadRoutes(): void
    {
        Route::middleware(['api', 'force.json'])
            ->prefix('api/v1')
            ->group(__DIR__ . '/Routes/api.php');
    }

    /**
     * Load module migrations.
     */
    protected function loadMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
    }
}

