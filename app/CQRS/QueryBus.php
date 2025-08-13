<?php

namespace App\CQRS;

use Illuminate\Container\Container;

class QueryBus
{
    public function __construct(
        private readonly Container $container
    ) {}

    public function ask(object $query): mixed
    {
        $handlerClass = $this->getHandlerClass($query);
        
        if (!class_exists($handlerClass)) {
            throw new \InvalidArgumentException("Handler not found for query: " . get_class($query));
        }

        $handler = $this->container->make($handlerClass);
        
        return $handler->handle($query);
    }

    private function getHandlerClass(object $query): string
    {
        $queryClass = get_class($query);
        $queryName = class_basename($queryClass);
        
        return str_replace('Queries\\' . $queryName, 'Handlers\\' . $queryName . 'Handler', $queryClass);
    }
}