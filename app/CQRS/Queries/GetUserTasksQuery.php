<?php

namespace App\CQRS\Queries;

use App\Models\User;
use App\DTOs\TaskFilterDTO;

class GetUserTasksQuery
{
    public function __construct(
        public readonly User $user,
        public readonly TaskFilterDTO $filters
    ) {}
}