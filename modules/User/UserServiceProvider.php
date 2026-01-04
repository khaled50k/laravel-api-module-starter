<?php

declare(strict_types=1);

namespace Modules\User;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\User\Repositories\UserRepository;
use Modules\User\Services\UserService;

class UserServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind repository
        $this->app->bind(UserRepository::class, function ($app) {
            return new UserRepository(new User());
        });

        // Bind service
        $this->app->bind(UserService::class, function ($app) {
            return new UserService($app->make(UserRepository::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutes();
        $this->loadMigrations();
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

