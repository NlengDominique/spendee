<?php

namespace App\Contracts;

interface CacheServiceInterface
{
    public function remember(string $key, int $ttl, callable $callback): mixed;
    
    public function forget(string $key): bool;
    
    public function flush(): bool;
    
    public function generateKey(string $prefix, array $params): string;
}