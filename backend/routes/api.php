<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes: no token needed.
Route::get('/health', HealthController::class);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes: a valid Sanctum token is required, and requests are rate limited to 60 per minute.
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    // Creates the standard index, store, show, update and destroy routes.
    Route::apiResource('tasks', TaskController::class);

    // Custom action route.
    Route::patch('/tasks/{task}/complete', [TaskController::class, 'complete']);
});