<?php

namespace App\Services;

use App\Contracts\TaskAuthorizationInterface;
use App\Models\Task;
use App\Models\User;

class TaskAuthorizationService implements TaskAuthorizationInterface
{
    public function canView(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task);
    }

    public function canUpdate(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task);
    }

    public function canDelete(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task);
    }

    private function isOwner(User $user, Task $task): bool
    {
        return $task->user_id === $user->id;
    }
}