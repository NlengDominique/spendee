<?php

namespace App\CQRS\Handlers;

use App\CQRS\Queries\GetTaskQuery;
use App\Services\TaskService;
use App\Models\Task;

class GetTaskQueryHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(GetTaskQuery $query): Task
    {
        return $this->taskService->getTask($query->taskId, $query->user);
    }
}