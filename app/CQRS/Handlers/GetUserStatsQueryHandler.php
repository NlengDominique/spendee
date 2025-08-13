<?php

namespace App\CQRS\Handlers;

use App\CQRS\Queries\GetUserStatsQuery;
use App\Services\TaskService;

class GetUserStatsQueryHandler
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function handle(GetUserStatsQuery $query): array
    {
        return $this->taskService->getUserStats($query->user);
    }
}