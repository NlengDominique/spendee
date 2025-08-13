<?php

namespace App\CQRS;

use Illuminate\Container\Container;

class CommandBus
{
    public function __construct(
        private readonly Container $container
    ) {}

    public function dispatch(object $command): mixed
    {
        $handlerClass = $this->getHandlerClass($command);
        
        if (!class_exists($handlerClass)) {
            throw new \InvalidArgumentException("Handler not found for command: " . get_class($command));
        }

        $handler = $this->container->make($handlerClass);
        
        return $handler->handle($command);
    }

    private function getHandlerClass(object $command): string
    {
        $commandClass = get_class($command);
        $commandName = class_basename($commandClass);
        
        return str_replace('Commands\\' . $commandName, 'Handlers\\' . $commandName . 'Handler', $commandClass);
    }
}