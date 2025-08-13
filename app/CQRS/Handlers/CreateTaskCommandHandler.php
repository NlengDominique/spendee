<?php

namespace App\CQRS\Handlers;

use App\CQRS\Commands\CreateTaskCommand;
use App\Services\TaskService;
use App\Models\Task;

class CreateTaskCommandHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(CreateTaskCommand $command): Task
    {
        return $this->taskService->createTask($command->user, $command->taskData);
    }
}