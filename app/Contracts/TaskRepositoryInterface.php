<?php

namespace App\Contracts;

use App\Models\Task;
use App\Models\User;
use App\DTOs\TaskFilterDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TaskRepositoryInterface
{
    public function findByUser(User $user, TaskFilterDTO $filters): LengthAwarePaginator;
    
    public function findById(int $id): ?Task;
    
    public function create(User $user, array $data): Task;
    
    public function update(Task $task, array $data): Task;
    
    public function delete(Task $task): bool;
    
    public function getCompletedTasks(User $user, int $page = 1, int $perPage = 15): LengthAwarePaginator;
    
    public function getUserStats(User $user): array;
}