<?php

namespace App\Contracts;

use App\Models\Task;
use App\Models\User;

interface TaskAuthorizationInterface
{
    public function canView(User $user, Task $task): bool;
    
    public function canUpdate(User $user, Task $task): bool;
    
    public function canDelete(User $user, Task $task): bool;
}