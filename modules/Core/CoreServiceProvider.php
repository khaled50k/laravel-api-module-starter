<?php

declare(strict_types=1);

namespace Modules\Core;

use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register module configuration
        $this->mergeConfigFrom(__DIR__ . '/Config/core.php', 'modules.core');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__ . '/Config/core.php' => config_path('modules/core.php'),
        ], 'core-config');
    }
}
