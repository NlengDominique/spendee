<?php

namespace App\CQRS\Handlers;

use App\CQRS\Commands\CompleteTaskCommand;
use App\Services\TaskService;
use App\Models\Task;

class CompleteTaskCommandHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(CompleteTaskCommand $command): Task
    {
        return $this->taskService->markTaskAsCompleted($command->task, $command->user);
    }
}