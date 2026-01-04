<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Audit\Controllers\AuditController;

/*
|--------------------------------------------------------------------------
| Audit Module API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('audit-logs')->name('audit.')->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/statistics', [AuditController::class, 'statistics'])->name('statistics');
        Route::get('/timeline', [AuditController::class, 'timeline'])->name('timeline');
        Route::post('/export', [AuditController::class, 'export'])->name('export');
        Route::get('/model', [AuditController::class, 'forModel'])->name('model');
        Route::get('/user/{user}', [AuditController::class, 'forUser'])->name('user');
        Route::get('/{log}', [AuditController::class, 'show'])->name('show');
    });
});
