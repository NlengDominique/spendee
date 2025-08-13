<?php

namespace App\CQRS\Queries;

use App\Models\User;

class GetTaskQuery
{
    public function __construct(
        public readonly int $taskId,
        public readonly User $user
    ) {}
}