<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Auth\Controllers\LoginController;
use Modules\Auth\Controllers\PasswordResetController;
use Modules\Auth\Controllers\RegisterController;

/*
|--------------------------------------------------------------------------
| Auth Module API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->name('auth.')->group(function () {
    // Public routes (rate limited)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [RegisterController::class, 'register'])
            ->name('register');

        Route::post('login', [LoginController::class, 'login'])
            ->name('login');

        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])
            ->name('password.forgot');

        Route::post('reset-password', [PasswordResetController::class, 'reset'])
            ->name('password.reset');
    });

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])
            ->name('logout');

        Route::post('logout-all', [LoginController::class, 'logoutAll'])
            ->name('logout.all');

        Route::post('refresh', [LoginController::class, 'refresh'])
            ->name('refresh');

        Route::get('me', [LoginController::class, 'me'])
            ->name('me');
    });
});
