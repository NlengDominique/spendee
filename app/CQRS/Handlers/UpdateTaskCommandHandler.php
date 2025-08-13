<?php

namespace App\CQRS\Handlers;

use App\CQRS\Commands\UpdateTaskCommand;
use App\Services\TaskService;
use App\Models\Task;

class UpdateTaskCommandHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(UpdateTaskCommand $command): Task
    {
        return $this->taskService->updateTask($command->task, $command->user, $command->data);
    }
}