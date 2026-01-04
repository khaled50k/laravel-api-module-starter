<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Audit\AuditServiceProvider;
use Modules\Auth\AuthServiceProvider;
use Modules\Core\CoreServiceProvider;
use Modules\Role\RoleServiceProvider;
use Modules\User\UserServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The module service providers to register.
     *
     * @var array<class-string<ServiceProvider>>
     */
    protected array $moduleProviders = [
        CoreServiceProvider::class,
        AuthServiceProvider::class,
        UserServiceProvider::class,
        RoleServiceProvider::class,
        AuditServiceProvider::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register all module service providers
        foreach ($this->moduleProviders as $provider) {
            $this->app->register($provider);
        }

        // Register Scramble for API documentation (only in non-production)
        if (! $this->app->environment('production')) {
            $this->app->register(\Dedoc\Scramble\ScrambleServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureSuperAdminGate();
    }

    /**
     * Configure rate limiting for different API endpoints.
     */
    protected function configureRateLimiting(): void
    {
        // General API rate limit
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(
                config('api.rate_limiting.limits.api', 60)
            )->by($request->user()?->id ?: $request->ip());
        });

        // Auth endpoints (login, register, password reset) - stricter limit
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(
                config('api.rate_limiting.limits.auth', 5)
            )->by($request->ip());
        });

        // Sensitive operations (role changes, user deletion, etc.)
        RateLimiter::for('sensitive', function (Request $request) {
            return Limit::perMinute(
                config('api.rate_limiting.limits.sensitive', 10)
            )->by($request->user()?->id ?: $request->ip());
        });

        // Upload endpoints
        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        // Export endpoints
        RateLimiter::for('exports', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });
    }

    /**
     * Configure super admin gate to bypass all authorization checks.
     */
    protected function configureSuperAdminGate(): void
    {
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('super-admin')) {
                return true;
            }

            return null;
        });
    }
}
