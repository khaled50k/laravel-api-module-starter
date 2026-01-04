<?php

declare(strict_types=1);

namespace Modules\Auth;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Auth\Services\AuthService;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register AuthService as singleton
        $this->app->singleton(AuthService::class, function ($app) {
            return new AuthService();
        });

        // Merge configuration
        $this->mergeConfigFrom(__DIR__ . '/Config/auth.php', 'modules.auth');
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
            __DIR__ . '/Config/auth.php' => config_path('modules/auth.php'),
        ], 'auth-config');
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

