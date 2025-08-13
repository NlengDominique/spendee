<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use App\DTOs\TaskFilterDTO;
use App\DTOs\TaskDTO;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    /**
     * Display a listing of tasks with filtering and sorting.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = TaskFilterDTO::fromRequest($request->all());
        $tasks = $this->taskService->getUserTasks($request->user(), $filters);

        return response()->json([
            'success' => true,
            'data' => $tasks,
            'message' => 'Tasks retrieved successfully'
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $taskData = TaskDTO::fromRequest($request->validated());
        $task = $this->taskService->createTask($request->user(), $taskData);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Task created successfully'
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified task.
     */
    public function show(Request $request, Task $task): JsonResponse
    {
        try {
            $foundTask = $this->taskService->getTask($task->id, $request->user());

            return response()->json([
                'success' => true,
                'data' => new TaskResource($foundTask),
                'message' => 'Task retrieved successfully'
            ]);
        } catch (\App\Exceptions\TaskNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        try {
            $updatedTask = $this->taskService->updateTask($task, $request->user(), $request->validated());

            return response()->json([
                'success' => true,
                'data' => new TaskResource($updatedTask),
                'message' => 'Task updated successfully'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        try {
            $this->taskService->deleteTask($task, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Task deleted successfully'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Mark a task as completed.
     */
    public function complete(Request $request, Task $task): JsonResponse
    {
        try {
            $completedTask = $this->taskService->markTaskAsCompleted($task, $request->user());

            return response()->json([
                'success' => true,
                'data' => new TaskResource($completedTask),
                'message' => 'Task marked as completed'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Mark a task as pending.
     */
    public function incomplete(Request $request, Task $task): JsonResponse
    {
        try {
            $pendingTask = $this->taskService->markTaskAsPending($task, $request->user());

            return response()->json([
                'success' => true,
                'data' => new TaskResource($pendingTask),
                'message' => 'Task marked as pending'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    /**
     * Get completed tasks.
     */
    public function completed(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 15);
        
        $tasks = $this->taskService->getCompletedTasks($request->user(), $page, $perPage);

        return response()->json([
            'success' => true,
            'data' => $tasks,
            'message' => 'Completed tasks retrieved successfully'
        ]);
    }

    /**
     * Get user task statistics.
     */
    public function stats(Request $request): JsonResponse
    {
        $stats = $this->taskService->getUserStats($request->user());

        return response()->json([
            'success' => true,
            'data' => $stats,
            'message' => 'Task statistics retrieved successfully'
        ]);
    }

    /**
     * Warm up cache for user.
     */
    public function warmCache(Request $request): JsonResponse
    {
        $this->taskService->warmUpUserCache($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Cache warmed up successfully'
        ]);
    }
}
