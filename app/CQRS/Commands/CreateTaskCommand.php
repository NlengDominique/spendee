<?php

namespace App\CQRS\Commands;

use App\Models\User;
use App\DTOs\TaskDTO;

class CreateTaskCommand
{
    public function __construct(
        public readonly User $user,
        public readonly TaskDTO $taskData,
        public readonly array $metadata = []
    ) {}
}