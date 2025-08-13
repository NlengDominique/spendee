<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PerformanceMonitor
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $startQueries = count(DB::getQueryLog());
        
        // Enable query logging
        DB::enableQueryLog();

        $response = $next($request);

        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        $queryCount = count(DB::getQueryLog()) - $startQueries;

        // Add performance headers
        $response->headers->set('X-Response-Time', round($executionTime, 2) . 'ms');
        $response->headers->set('X-Query-Count', $queryCount);
        $response->headers->set('X-Memory-Usage', round(memory_get_peak_usage(true) / 1024 / 1024, 2) . 'MB');

        // Log slow requests (over 1 second)
        if ($executionTime > 1000) {
            Log::warning('Slow request detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'execution_time' => $executionTime,
                'query_count' => $queryCount,
                'memory_usage' => memory_get_peak_usage(true),
                'user_id' => $request->user()?->id,
            ]);
        }

        // Log queries for debugging (only in development)
        if (config('app.debug') && $queryCount > 10) {
            Log::info('High query count detected', [
                'url' => $request->fullUrl(),
                'query_count' => $queryCount,
                'queries' => DB::getQueryLog(),
            ]);
        }

        return $response;
    }
}