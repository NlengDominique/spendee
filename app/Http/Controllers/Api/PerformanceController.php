<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class PerformanceController extends Controller
{
    /**
     * Get system performance metrics
     */
    public function metrics(Request $request)
    {
        $metrics = [
            'cache' => $this->getCacheMetrics(),
            'database' => $this->getDatabaseMetrics(),
            'memory' => $this->getMemoryMetrics(),
            'system' => $this->getSystemMetrics(),
        ];

        return response()->json($metrics);
    }

    /**
     * Get cache performance metrics
     */
    private function getCacheMetrics(): array
    {
        try {
            if (config('cache.default') === 'redis') {
                $redis = Redis::connection();
                $info = $redis->info();
                
                return [
                    'driver' => 'redis',
                    'connected_clients' => $info['connected_clients'] ?? 0,
                    'used_memory' => $info['used_memory_human'] ?? '0B',
                    'keyspace_hits' => $info['keyspace_hits'] ?? 0,
                    'keyspace_misses' => $info['keyspace_misses'] ?? 0,
                    'hit_rate' => $this->calculateHitRate($info),
                ];
            }
            
            return [
                'driver' => config('cache.default'),
                'status' => 'connected',
            ];
        } catch (\Exception $e) {
            return [
                'driver' => config('cache.default'),
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get database performance metrics
     */
    private function getDatabaseMetrics(): array
    {
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $connectionTime = (microtime(true) - $start) * 1000;

            // Get table sizes
            $taskCount = DB::table('tasks')->count();
            $userCount = DB::table('users')->count();

            return [
                'connection_time' => round($connectionTime, 2) . 'ms',
                'total_tasks' => $taskCount,
                'total_users' => $userCount,
                'driver' => config('database.default'),
                'status' => 'connected',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get memory usage metrics
     */
    private function getMemoryMetrics(): array
    {
        return [
            'current_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . 'MB',
            'peak_usage' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . 'MB',
            'limit' => ini_get('memory_limit'),
        ];
    }

    /**
     * Get system metrics
     */
    private function getSystemMetrics(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_time' => now()->toISOString(),
            'timezone' => config('app.timezone'),
            'environment' => config('app.env'),
            'debug_mode' => config('app.debug'),
        ];
    }

    /**
     * Calculate cache hit rate
     */
    private function calculateHitRate(array $info): string
    {
        $hits = $info['keyspace_hits'] ?? 0;
        $misses = $info['keyspace_misses'] ?? 0;
        $total = $hits + $misses;
        
        if ($total === 0) {
            return '0%';
        }
        
        return round(($hits / $total) * 100, 2) . '%';
    }

    /**
     * Clear all caches
     */
    public function clearCache(Request $request)
    {
        try {
            Cache::flush();
            
            // Clear Laravel caches
            \Artisan::call('cache:clear');
            \Artisan::call('config:clear');
            \Artisan::call('route:clear');
            \Artisan::call('view:clear');
            
            return response()->json([
                'message' => 'All caches cleared successfully',
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to clear caches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Warm up application caches
     */
    public function warmCache(Request $request)
    {
        try {
            // Cache configuration
            \Artisan::call('config:cache');
            \Artisan::call('route:cache');
            \Artisan::call('view:cache');
            
            // Warm up common data
            Cache::rememberForever('app.priorities', function () {
                return ['low', 'medium', 'high'];
            });
            
            Cache::rememberForever('app.statuses', function () {
                return ['pending', 'completed'];
            });
            
            return response()->json([
                'message' => 'Caches warmed up successfully',
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to warm up caches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Health check endpoint
     */
    public function health(Request $request)
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
        ];

        $allHealthy = collect($checks)->every(fn($check) => $check['status'] === 'healthy');
        $statusCode = $allHealthy ? 200 : 503;

        return response()->json([
            'status' => $allHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toISOString(),
            'checks' => $checks,
        ], $statusCode);
    }

    /**
     * Check database health
     */
    private function checkDatabase(): array
    {
        try {
            DB::select('SELECT 1');
            return ['status' => 'healthy'];
        } catch (\Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }

    /**
     * Check cache health
     */
    private function checkCache(): array
    {
        try {
            Cache::put('health_check', 'ok', 10);
            $value = Cache::get('health_check');
            return $value === 'ok' 
                ? ['status' => 'healthy'] 
                : ['status' => 'unhealthy', 'error' => 'Cache read/write failed'];
        } catch (\Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }

    /**
     * Check storage health
     */
    private function checkStorage(): array
    {
        try {
            $testFile = storage_path('app/health_check.txt');
            file_put_contents($testFile, 'ok');
            $content = file_get_contents($testFile);
            unlink($testFile);
            
            return $content === 'ok' 
                ? ['status' => 'healthy'] 
                : ['status' => 'unhealthy', 'error' => 'Storage read/write failed'];
        } catch (\Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }
}