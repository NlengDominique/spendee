<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TaskCacheService
{
    private const CACHE_TTL = 3600; // 1 hour
    private const USER_TASKS_PREFIX = 'user_tasks_';
    private const TASK_PREFIX = 'task_';
    private const USER_STATS_PREFIX = 'user_stats_';

    /**
     * Get cached user tasks with filters
     */
    public function getUserTasks(User $user, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $cacheKey = $this->generateTasksCacheKey($user->id, $filters, $page, $perPage);
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user, $filters, $page, $perPage) {
            Log::info("Cache miss for user tasks", ['user_id' => $user->id, 'filters' => $filters]);
            
            $query = $user->tasks();
            
            // Apply filters
            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }
            
            if (isset($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }
            
            if (isset($filters['due_date_from'])) {
                $query->whereDate('due_date', '>=', $filters['due_date_from']);
            }
            
            if (isset($filters['due_date_to'])) {
                $query->whereDate('due_date', '<=', $filters['due_date_to']);
            }
            
            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            
            $allowedSortFields = ['created_at', 'due_date', 'priority', 'title', 'status'];
            if (in_array($sortBy, $allowedSortFields)) {
                if ($sortBy === 'priority') {
                    $query->orderByRaw("FIELD(priority, 'high', 'medium', 'low')");
                } else {
                    $query->orderBy($sortBy, $sortOrder);
                }
            }
            
            return $query->paginate($perPage, ['*'], 'page', $page)->toArray();
        });
    }

    /**
     * Get cached single task
     */
    public function getTask(int $taskId): ?Task
    {
        $cacheKey = self::TASK_PREFIX . $taskId;
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($taskId) {
            Log::info("Cache miss for task", ['task_id' => $taskId]);
            return Task::find($taskId);
        });
    }

    /**
     * Get cached user statistics
     */
    public function getUserStats(User $user): array
    {
        $cacheKey = self::USER_STATS_PREFIX . $user->id;
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user) {
            Log::info("Cache miss for user stats", ['user_id' => $user->id]);
            
            $tasks = $user->tasks();
            
            return [
                'total_tasks' => $tasks->count(),
                'completed_tasks' => $tasks->where('status', 'completed')->count(),
                'pending_tasks' => $tasks->where('status', 'pending')->count(),
                'high_priority_tasks' => $tasks->where('priority', 'high')->count(),
                'overdue_tasks' => $tasks->where('due_date', '<', now())->where('status', 'pending')->count(),
                'tasks_due_today' => $tasks->whereDate('due_date', today())->where('status', 'pending')->count(),
            ];
        });
    }

    /**
     * Invalidate user-related caches
     */
    public function invalidateUserCaches(int $userId): void
    {
        // Clear user tasks cache (all variations)
        $this->clearUserTasksCaches($userId);
        
        // Clear user stats cache
        Cache::forget(self::USER_STATS_PREFIX . $userId);
        
        Log::info("Invalidated user caches", ['user_id' => $userId]);
    }

    /**
     * Invalidate task-specific cache
     */
    public function invalidateTaskCache(int $taskId): void
    {
        Cache::forget(self::TASK_PREFIX . $taskId);
        Log::info("Invalidated task cache", ['task_id' => $taskId]);
    }

    /**
     * Clear all user tasks caches (with different filter combinations)
     */
    private function clearUserTasksCaches(int $userId): void
    {
        // This is a simplified approach - in production, you might want to use cache tags
        $patterns = [
            self::USER_TASKS_PREFIX . $userId . '_*'
        ];
        
        foreach ($patterns as $pattern) {
            // For Redis, you could use SCAN to find and delete matching keys
            // For now, we'll use a simpler approach with known cache keys
            $this->clearCachePattern($pattern);
        }
    }

    /**
     * Generate cache key for user tasks
     */
    private function generateTasksCacheKey(int $userId, array $filters, int $page, int $perPage): string
    {
        $filterString = http_build_query($filters);
        return self::USER_TASKS_PREFIX . $userId . '_' . md5($filterString . '_page_' . $page . '_per_' . $perPage);
    }

    /**
     * Clear cache by pattern (simplified implementation)
     */
    private function clearCachePattern(string $pattern): void
    {
        // This is a simplified implementation
        // In production, you'd want to use Redis SCAN or cache tags
        try {
            if (config('cache.default') === 'redis') {
                $redis = Cache::getRedis();
                $keys = $redis->keys($pattern);
                if (!empty($keys)) {
                    $redis->del($keys);
                }
            }
        } catch (\Exception $e) {
            Log::warning("Failed to clear cache pattern: " . $pattern, ['error' => $e->getMessage()]);
        }
    }

    /**
     * Warm up cache for user
     */
    public function warmUpUserCache(User $user): void
    {
        // Pre-load common queries
        $this->getUserTasks($user, [], 1, 15);
        $this->getUserTasks($user, ['status' => 'pending'], 1, 15);
        $this->getUserTasks($user, ['status' => 'completed'], 1, 15);
        $this->getUserStats($user);
        
        Log::info("Warmed up cache for user", ['user_id' => $user->id]);
    }
}