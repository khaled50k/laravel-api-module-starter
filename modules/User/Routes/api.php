<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\User\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| User Module API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}', [UserController::class, 'show'])->name('show');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');

        // Status actions
        Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])->name('deactivate');
        Route::post('/{user}/activate', [UserController::class, 'activate'])->name('activate');

        // Role management
        Route::put('/{user}/roles', [UserController::class, 'syncRoles'])->name('roles.sync');

        // Permission management
        Route::get('/{user}/permissions', [UserController::class, 'permissions'])->name('permissions.index');
        Route::put('/{user}/permissions', [UserController::class, 'syncPermissions'])->name('permissions.sync');
        Route::post('/{user}/permissions', [UserController::class, 'givePermission'])->name('permissions.give');
        Route::delete('/{user}/permissions', [UserController::class, 'revokePermission'])->name('permissions.revoke');
    });
});
