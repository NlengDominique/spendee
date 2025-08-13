<?php

namespace App\CQRS\Handlers;

use App\CQRS\Queries\GetUserTasksQuery;
use App\Services\TaskService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GetUserTasksQueryHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(GetUserTasksQuery $query): LengthAwarePaginator
    {
        return $this->taskService->getUserTasks($query->user, $query->filters);
    }
}