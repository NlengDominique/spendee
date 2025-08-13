<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

class PerformanceServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register the TaskCacheService
        $this->app->singleton(\App\Services\TaskCacheService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Enable query logging in development
        if (config('app.debug')) {
            DB::listen(function (QueryExecuted $query) {
                if ($query->time > 100) { // Log queries taking more than 100ms
                    Log::warning('Slow query detected', [
                        'sql' => $query->sql,
                        'bindings' => $query->bindings,
                        'time' => $query->time . 'ms',
                    ]);
                }
            });
        }

        // Optimize database connections
        $this->optimizeDatabaseConnections();

        // Set up cache tags for better cache management
        $this->setupCacheTags();

        // Preload commonly used data
        $this->preloadCommonData();
    }

    /**
     * Optimize database connection settings
     */
    private function optimizeDatabaseConnections(): void
    {
        // Set connection options for better performance
        config([
            'database.connections.mysql.options' => [
                \PDO::ATTR_EMULATE_PREPARES => false,
                \PDO::ATTR_STRINGIFY_FETCHES => false,
                \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                \PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'",
            ],
        ]);
    }

    /**
     * Setup cache tags for better cache invalidation
     */
    private function setupCacheTags(): void
    {
        // This would be implemented with Redis or Memcached that support tags
        // For now, we'll use the cache service we created
    }

    /**
     * Preload commonly used data into cache
     */
    private function preloadCommonData(): void
    {
        // Preload configuration that doesn't change often
        Cache::rememberForever('app.config.priorities', function () {
            return ['low', 'medium', 'high'];
        });

        Cache::rememberForever('app.config.statuses', function () {
            return ['pending', 'completed'];
        });
    }
}