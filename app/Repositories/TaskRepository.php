<?php

namespace App\Repositories;

use App\Contracts\TaskRepositoryInterface;
use App\Models\Task;
use App\Models\User;
use App\DTOs\TaskFilterDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaskRepository implements TaskRepositoryInterface
{
    public function findByUser(User $user, TaskFilterDTO $filters): LengthAwarePaginator
    {
        $query = $user->tasks();

        $this->applyFilters($query, $filters);
        $this->applySorting($query, $filters);

        return $query->paginate($filters->perPage, ['*'], 'page', $filters->page);
    }

    public function findById(int $id): ?Task
    {
        return Task::find($id);
    }

    public function create(User $user, array $data): Task
    {
        return $user->tasks()->create($data);
    }

    public function update(Task $task, array $data): Task
    {
        $task->update($data);
        return $task->fresh();
    }

    public function delete(Task $task): bool
    {
        return $task->delete();
    }

    public function getCompletedTasks(User $user, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        return $user->tasks()
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getUserStats(User $user): array
    {
        $tasks = $user->tasks();

        return [
            'total_tasks' => $tasks->count(),
            'completed_tasks' => $tasks->where('status', 'completed')->count(),
            'pending_tasks' => $tasks->where('status', 'pending')->count(),
            'high_priority_tasks' => $tasks->where('priority', 'high')->count(),
            'overdue_tasks' => $tasks->where('due_date', '<', now())
                ->where('status', 'pending')->count(),
            'tasks_due_today' => $tasks->whereDate('due_date', today())
                ->where('status', 'pending')->count(),
        ];
    }

    private function applyFilters($query, TaskFilterDTO $filters): void
    {
        if ($filters->status) {
            $query->where('status', $filters->status);
        }

        if ($filters->priority) {
            $query->where('priority', $filters->priority);
        }

        if ($filters->dueDateFrom) {
            $query->whereDate('due_date', '>=', $filters->dueDateFrom);
        }

        if ($filters->dueDateTo) {
            $query->whereDate('due_date', '<=', $filters->dueDateTo);
        }
    }

    private function applySorting($query, TaskFilterDTO $filters): void
    {
        $allowedSortFields = ['created_at', 'due_date', 'priority', 'title', 'status'];
        
        if (!in_array($filters->sortBy, $allowedSortFields)) {
            return;
        }

        if ($filters->sortBy === 'priority') {
            $query->orderByRaw("FIELD(priority, 'high', 'medium', 'low')");
        } else {
            $query->orderBy($filters->sortBy, $filters->sortOrder);
        }
    }
}