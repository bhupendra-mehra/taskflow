<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\TokenController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/**
 * Admin portal web routes (prefix: /admin, name prefix: admin.).
 * Loaded from routes/web.php and wrapped with AdminSecurityHeaders middleware.
 */
Route::prefix('admin')
    ->name('admin.')
    ->middleware('admin.headers')
    ->group(function () {
        // Guest routes (rate-limited to mitigate brute-force login attempts)
        Route::middleware('guest')->group(function () {
            Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
            Route::post('/login', [AuthController::class, 'login'])
                ->middleware('throttle:10,1')
                ->name('login.store');
        });

        // Authenticated administrator routes
        Route::middleware(['auth', 'admin'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            Route::get('/', DashboardController::class)->name('dashboard');

            // User management
            Route::resource('users', UserController::class);
            Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
                ->name('users.toggle-status');
            Route::delete('/users/{user}/tokens', [UserController::class, 'revokeTokens'])
                ->name('users.tokens.destroy');

            // Task management
            Route::resource('tasks', TaskController::class)->except(['show']);
            Route::patch('/tasks/{task}/complete', [TaskController::class, 'complete'])
                ->name('tasks.complete');

            // Active Sanctum API tokens
            Route::get('/tokens', [TokenController::class, 'index'])->name('tokens.index');
            Route::delete('/tokens/{token}', [TokenController::class, 'destroy'])->name('tokens.destroy');

            // Immutable admin audit log
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });
