<?php

namespace App\Services;

use App\Contracts\CacheServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CacheService implements CacheServiceInterface
{
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        return Cache::remember($key, $ttl, function () use ($callback, $key) {
            Log::info("Cache miss", ['key' => $key]);
            return $callback();
        });
    }

    public function forget(string $key): bool
    {
        if (str_contains($key, '*')) {
            return $this->forgetPattern($key);
        }

        return Cache::forget($key);
    }

    public function flush(): bool
    {
        return Cache::flush();
    }

    public function generateKey(string $prefix, array $params): string
    {
        $paramString = empty($params) ? '' : '_' . md5(serialize($params));
        return $prefix . $paramString;
    }

    private function forgetPattern(string $pattern): bool
    {
        try {
            if (config('cache.default') === 'redis') {
                $redis = Cache::getRedis();
                $keys = $redis->keys($pattern);
                if (!empty($keys)) {
                    $redis->del($keys);
                    return true;
                }
            }
            return false;
        } catch (\Exception $e) {
            Log::warning("Failed to clear cache pattern: " . $pattern, ['error' => $e->getMessage()]);
            return false;
        }
    }
}