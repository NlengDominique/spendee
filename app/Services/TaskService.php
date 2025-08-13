<?php

namespace App\Services;

use App\Contracts\TaskRepositoryInterface;
use App\Contracts\CacheServiceInterface;
use App\Contracts\TaskAuthorizationInterface;
use App\Models\Task;
use App\Models\User;
use App\DTOs\TaskFilterDTO;
use App\DTOs\TaskDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaskService
{
    public function __construct(
        private readonly TaskRepositoryInterface $taskRepository,
        private readonly CacheServiceInterface $cacheService,
        private readonly TaskAuthorizationInterface $authorization
    ) {}

    public function getUserTasks(User $user, TaskFilterDTO $filters): LengthAwarePaginator
    {
        $cacheKey = $this->cacheService->generateKey("user_tasks_{$user->id}", [$filters->getCacheKey()]);

        return $this->cacheService->remember($cacheKey, 3600, function () use ($user, $filters) {
            return $this->taskRepository->findByUser($user, $filters);
        });
    }

    public function getTask(int $taskId, User $user): Task
    {
        $task = $this->taskRepository->findById($taskId);

        if (!$task) {
            throw new \App\Exceptions\TaskNotFoundException();
        }

        if (!$this->authorization->canView($user, $task)) {
            throw new \App\Exceptions\UnauthorizedTaskAccessException();
        }

        return $task;
    }

    public function createTask(User $user, TaskDTO $taskData): Task
    {
        return DB::transaction(function () use ($user, $taskData) {
            $task = $this->taskRepository->create($user, $taskData->toArray());
            $this->invalidateUserCaches($user->id);
            
            // Dispatch event for event sourcing
            event(new \App\Events\TaskCreated($task, $user, [
                'source' => 'api',
                'action' => 'create'
            ]));
            
            return $task;
        });
    }

    public function updateTask(Task $task, User $user, array $data): Task
    {
        if (!$this->authorization->canUpdate($user, $task)) {
            throw new \App\Exceptions\UnauthorizedTaskAccessException('You cannot update this task');
        }

        return DB::transaction(function () use ($task, $user, $data) {
            $originalData = $task->toArray();
            $updatedTask = $this->taskRepository->update($task, $data);
            $this->invalidateTaskCaches($task->id, $task->user_id);
            
            // Dispatch event for event sourcing
            event(new \App\Events\TaskUpdated(
                $updatedTask, 
                $user, 
                $originalData, 
                $updatedTask->toArray(),
                ['source' => 'api', 'action' => 'update']
            ));
            
            return $updatedTask;
        });
    }

    public function deleteTask(Task $task, User $user): bool
    {
        if (!$this->authorization->canDelete($user, $task)) {
            throw new \App\Exceptions\UnauthorizedTaskAccessException('You cannot delete this task');
        }

        return DB::transaction(function () use ($task, $user) {
            $taskId = $task->id;
            $userId = $task->user_id;
            $taskData = $task->toArray();
            
            $result = $this->taskRepository->delete($task);
            $this->invalidateTaskCaches($taskId, $userId);
            
            // Dispatch event for event sourcing
            event(new \App\Events\TaskDeleted($taskId, $user, $taskData, [
                'source' => 'api',
                'action' => 'delete'
            ]));
            
            return $result;
        });
    }

    public function markTaskAsCompleted(Task $task, User $user): Task
    {
        if (!$this->authorization->canUpdate($user, $task)) {
            throw new \App\Exceptions\UnauthorizedTaskAccessException('You cannot update this task');
        }

        return DB::transaction(function () use ($task, $user) {
            $task->markAsCompleted();
            $this->invalidateTaskCaches($task->id, $task->user_id);
            
            // Dispatch event for event sourcing
            event(new \App\Events\TaskCompleted($task->fresh(), $user, [
                'source' => 'api',
                'action' => 'complete'
            ]));
            
            return $task->fresh();
        });
    }

    public function markTaskAsPending(Task $task, User $user): Task
    {
        if (!$this->authorization->canUpdate($user, $task)) {
            throw new \App\Exceptions\UnauthorizedTaskAccessException('You cannot update this task');
        }

        return DB::transaction(function () use ($task, $user) {
            $originalData = $task->toArray();
            $task->markAsPending();
            $this->invalidateTaskCaches($task->id, $task->user_id);
            
            // Dispatch event for event sourcing
            event(new \App\Events\TaskUpdated(
                $task->fresh(), 
                $user, 
                $originalData, 
                $task->fresh()->toArray(),
                ['source' => 'api', 'action' => 'mark_pending']
            ));
            
            return $task->fresh();
        });
    }

    public function getCompletedTasks(User $user, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->cacheService->generateKey("completed_tasks_{$user->id}", [$page, $perPage]);

        return $this->cacheService->remember($cacheKey, 3600, function () use ($user, $page, $perPage) {
            return $this->taskRepository->getCompletedTasks($user, $page, $perPage);
        });
    }

    public function getUserStats(User $user): array
    {
        $cacheKey = $this->cacheService->generateKey("user_stats_{$user->id}", []);

        return $this->cacheService->remember($cacheKey, 3600, function () use ($user) {
            return $this->taskRepository->getUserStats($user);
        });
    }

    public function warmUpUserCache(User $user): void
    {
        // Pre-load common queries
        $this->getUserTasks($user, TaskFilterDTO::fromRequest([]));
        $this->getUserTasks($user, TaskFilterDTO::fromRequest(['status' => 'pending']));
        $this->getUserTasks($user, TaskFilterDTO::fromRequest(['status' => 'completed']));
        $this->getUserStats($user);
    }

    private function invalidateUserCaches(int $userId): void
    {
        $patterns = [
            "user_tasks_{$userId}_*",
            "completed_tasks_{$userId}_*",
            "user_stats_{$userId}_*"
        ];

        foreach ($patterns as $pattern) {
            $this->cacheService->forget($pattern);
        }
    }

    private function invalidateTaskCaches(int $taskId, int $userId): void
    {
        $this->cacheService->forget("task_{$taskId}");
        $this->invalidateUserCaches($userId);
    }
}