<?php

use Illuminate\Support\Facades\Route;

// V1 API Routes
Route::prefix('v1')->group(function () {
    // Authentication routes with rate limiting
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/register', [\App\Http\Controllers\Api\AuthController::class, 'register']);
        Route::post('/login', [\App\Http\Controllers\Api\AuthController::class, 'login']);
    });

    Route::post('/logout', [\App\Http\Controllers\Api\AuthController::class, 'logout'])->middleware('auth:sanctum');

    // MFA routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/mfa/enable', [\App\Http\Controllers\Api\AuthController::class, 'enableMfa']);
        Route::post('/mfa/verify', [\App\Http\Controllers\Api\AuthController::class, 'verifyMfa']);
        Route::post('/mfa/disable', [\App\Http\Controllers\Api\AuthController::class, 'disableMfa']);
    });

    // Task management routes (V1)
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('tasks', \App\Http\Controllers\Api\V1\TaskController::class);
        Route::post('/tasks/{task}/complete', [\App\Http\Controllers\Api\V1\TaskController::class, 'complete']);
        Route::post('/tasks/{task}/incomplete', [\App\Http\Controllers\Api\V1\TaskController::class, 'incomplete']);
        Route::get('/tasks/completed/list', [\App\Http\Controllers\Api\V1\TaskController::class, 'completed']);
        Route::get('/tasks/stats', [\App\Http\Controllers\Api\V1\TaskController::class, 'stats']);
        Route::post('/tasks/warm-cache', [\App\Http\Controllers\Api\V1\TaskController::class, 'warmCache']);
    });

    // Performance monitoring routes
    Route::get('/health', [\App\Http\Controllers\Api\PerformanceController::class, 'health']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/performance/metrics', [\App\Http\Controllers\Api\PerformanceController::class, 'metrics']);
        Route::post('/performance/clear-cache', [\App\Http\Controllers\Api\PerformanceController::class, 'clearCache']);
        Route::post('/performance/warm-cache', [\App\Http\Controllers\Api\PerformanceController::class, 'warmCache']);
    });
});