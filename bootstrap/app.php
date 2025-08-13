<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Performance monitoring middleware
        $middleware->append(\App\Http\Middleware\PerformanceMonitor::class);
        
        // Response caching middleware for API routes
        $middleware->appendToGroup('api', \App\Http\Middleware\CacheResponse::class . ':300');
        
        // Register middleware aliases
        $middleware->alias([
            'cache.response' => \App\Http\Middleware\CacheResponse::class,
            'performance.monitor' => \App\Http\Middleware\PerformanceMonitor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
