<?php

use Illuminate\Support\Facades\Route;

// V2 API Routes with Enhanced Features
Route::prefix('v2')->group(function () {
    // Authentication routes (same as V1 for now)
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

    // Enhanced Task management routes (V2)
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('tasks', \App\Http\Controllers\Api\V2\TaskController::class);
        Route::post('/tasks/{task}/complete', [\App\Http\Controllers\Api\V2\TaskController::class, 'complete']);
        Route::post('/tasks/{task}/incomplete', [\App\Http\Controllers\Api\V2\TaskController::class, 'incomplete']);
        Route::get('/tasks/completed/list', [\App\Http\Controllers\Api\V2\TaskController::class, 'completed']);
        Route::get('/tasks/stats', [\App\Http\Controllers\Api\V2\TaskController::class, 'stats']);
        Route::post('/tasks/warm-cache', [\App\Http\Controllers\Api\V2\TaskController::class, 'warmCache']);
        
        // V2 Enhanced endpoints
        Route::get('/tasks/{task}/history', [\App\Http\Controllers\Api\V2\TaskController::class, 'history']);
        Route::get('/tasks/analytics/productivity', [\App\Http\Controllers\Api\V2\TaskController::class, 'productivityAnalytics']);
        Route::post('/tasks/bulk-update', [\App\Http\Controllers\Api\V2\TaskController::class, 'bulkUpdate']);
        Route::get('/tasks/recommendations', [\App\Http\Controllers\Api\V2\TaskController::class, 'recommendations']);
    });

    // Event Sourcing endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/events/tasks/{taskId}', [\App\Http\Controllers\Api\V2\EventController::class, 'getTaskEvents']);
        Route::get('/events/user/{userId}', [\App\Http\Controllers\Api\V2\EventController::class, 'getUserEvents']);
        Route::post('/events/replay/{aggregateType}/{aggregateId}', [\App\Http\Controllers\Api\V2\EventController::class, 'replayEvents']);
    });

    // Real-time WebSocket endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/broadcasting/auth', [\App\Http\Controllers\Api\V2\RealtimeController::class, 'authenticate']);
        Route::get('/realtime/status', [\App\Http\Controllers\Api\V2\RealtimeController::class, 'status']);
        Route::get('/realtime/channels', [\App\Http\Controllers\Api\V2\RealtimeController::class, 'channels']);
        Route::get('/realtime/stats', [\App\Http\Controllers\Api\V2\RealtimeController::class, 'stats']);
        Route::post('/realtime/test-notification', [\App\Http\Controllers\Api\V2\RealtimeController::class, 'testNotification']);
    });

    // Performance monitoring routes (enhanced)
    Route::get('/health', [\App\Http\Controllers\Api\PerformanceController::class, 'health']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/performance/metrics', [\App\Http\Controllers\Api\PerformanceController::class, 'metrics']);
        Route::post('/performance/clear-cache', [\App\Http\Controllers\Api\PerformanceController::class, 'clearCache']);
        Route::post('/performance/warm-cache', [\App\Http\Controllers\Api\PerformanceController::class, 'warmCache']);
        Route::get('/performance/analytics', [\App\Http\Controllers\Api\V2\AnalyticsController::class, 'getAnalytics']);
    });
});