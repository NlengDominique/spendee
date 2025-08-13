<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\CQRS\CommandBus;
use App\CQRS\QueryBus;
use App\CQRS\Commands\CreateTaskCommand;
use App\CQRS\Commands\UpdateTaskCommand;
use App\CQRS\Commands\DeleteTaskCommand;
use App\CQRS\Commands\CompleteTaskCommand;
use App\CQRS\Queries\GetUserTasksQuery;
use App\CQRS\Queries\GetTaskQuery;
use App\CQRS\Queries\GetUserStatsQuery;
use App\DTOs\TaskFilterDTO;
use App\DTOs\TaskDTO;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly QueryBus $queryBus
    ) {}

    /**
     * Display a listing of tasks with filtering and sorting.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = TaskFilterDTO::fromRequest($request->all());
        $query = new GetUserTasksQuery($request->user(), $filters);
        $tasks = $this->queryBus->ask($query);

        return response()->json([
            'success' => true,
            'data' => $tasks,
            'message' => 'Tasks retrieved successfully',
            'version' => 'v1'
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $taskData = TaskDTO::fromRequest($request->validated());
        $command = new CreateTaskCommand($request->user(), $taskData, [
            'api_version' => 'v1',
            'user_agent' => $request->header('User-Agent')
        ]);
        
        $task = $this->commandBus->dispatch($command);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Task created successfully',
            'version' => 'v1'
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified task.
     */
    public function show(Request $request, Task $task): JsonResponse
    {
        try {
            $query = new GetTaskQuery($task->id, $request->user());
            $foundTask = $this->queryBus->ask($query);

            return response()->json([
                'success' => true,
                'data' => new TaskResource($foundTask),
                'message' => 'Task retrieved successfully',
                'version' => 'v1'
            ]);
        } catch (\App\Exceptions\TaskNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v1'
            ], $e->getCode());
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v1'
            ], $e->getCode());
        }
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        try {
            $command = new UpdateTaskCommand($task, $request->user(), $request->validated(), [
                'api_version' => 'v1',
                'user_agent' => $request->header('User-Agent')
            ]);
            
            $updatedTask = $this->commandBus->dispatch($command);

            return response()->json([
                'success' => true,
                'data' => new TaskResource($updatedTask),
                'message' => 'Task updated successfully',
                'version' => 'v1'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v1'
            ], $e->getCode());
        }
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        try {
            $command = new DeleteTaskCommand($task, $request->user(), [
                'api_version' => 'v1',
                'user_agent' => $request->header('User-Agent')
            ]);
            
            $this->commandBus->dispatch($command);

            return response()->json([
                'success' => true,
                'message' => 'Task deleted successfully',
                'version' => 'v1'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v1'
            ], $e->getCode());
        }
    }

    /**
     * Mark a task as completed.
     */
    public function complete(Request $request, Task $task): JsonResponse
    {
        try {
            $command = new CompleteTaskCommand($task, $request->user(), [
                'api_version' => 'v1',
                'user_agent' => $request->header('User-Agent')
            ]);
            
            $completedTask = $this->commandBus->dispatch($command);

            return response()->json([
                'success' => true,
                'data' => new TaskResource($completedTask),
                'message' => 'Task marked as completed',
                'version' => 'v1'
            ]);
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v1'
            ], $e->getCode());
        }
    }

    /**
     * Get user task statistics.
     */
    public function stats(Request $request): JsonResponse
    {
        $query = new GetUserStatsQuery($request->user());
        $stats = $this->queryBus->ask($query);

        return response()->json([
            'success' => true,
            'data' => $stats,
            'message' => 'Task statistics retrieved successfully',
            'version' => 'v1'
        ]);
    }
}