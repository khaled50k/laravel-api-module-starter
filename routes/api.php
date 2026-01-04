<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
| Note: Module routes are loaded automatically by their respective
| service providers. This file contains only base API routes.
|
*/

// API Health Check (public)
Route::get('/health', function () {
    $checkDatabase = function () {
        try {
            $start = microtime(true);
            \DB::connection()->getPdo();
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => 'up',
                'latency_ms' => $latency,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'down',
                'error' => app()->environment('production') ? 'Database unavailable' : $e->getMessage(),
            ];
        }
    };

    $checkCache = function () {
        try {
            $start = microtime(true);
            $key = 'health_check_' . uniqid();
            \Cache::put($key, true, 10);
            $result = \Cache::get($key);
            \Cache::forget($key);
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => $result ? 'up' : 'down',
                'latency_ms' => $latency,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'down',
                'error' => app()->environment('production') ? 'Cache unavailable' : $e->getMessage(),
            ];
        }
    };

    $checks = [
        'database' => $checkDatabase(),
        'cache' => $checkCache(),
    ];

    $allHealthy = collect($checks)->every(fn($check) => $check['status'] === 'up');

    return response()->json([
        'success' => true,
        'status' => $allHealthy ? 'healthy' : 'degraded',
        'services' => $checks,
        'version' => config('api.version', 'v1'),
        'environment' => app()->environment(),
        'timestamp' => now()->toIso8601String(),
    ], $allHealthy ? 200 : 503);
});

// API Info (public)
Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'Welcome to the API',
        'data' => [
            'name' => config('app.name'),
            'version' => config('api.version', 'v1'),
            'documentation' => config('app.url') . '/docs/api',
        ],
        'meta' => [
            'timestamp' => now()->toIso8601String(),
        ],
    ]);
});
