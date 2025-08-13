<?php

namespace App\CQRS\Commands;

use App\Models\Task;
use App\Models\User;

class UpdateTaskCommand
{
    public function __construct(
        public readonly Task $task,
        public readonly User $user,
        public readonly array $data,
        public readonly array $metadata = []
    ) {}
}