<?php

namespace App\CQRS\Handlers;

use App\CQRS\Commands\DeleteTaskCommand;
use App\Services\TaskService;

class DeleteTaskCommandHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(DeleteTaskCommand $command): bool
    {
        return $this->taskService->deleteTask($command->task, $command->user);
    }
}