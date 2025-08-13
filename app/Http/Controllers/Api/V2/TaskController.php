<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\V2\TaskResource;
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
     * Display a listing of tasks with enhanced filtering and sorting.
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
            'version' => 'v2',
            'meta' => [
                'filters_applied' => $filters->toArray(),
                'total_count' => $tasks->total(),
                'current_page' => $tasks->currentPage(),
                'per_page' => $tasks->perPage(),
            ]
        ]);
    }

    /**
     * Store a newly created task with enhanced validation.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $taskData = TaskDTO::fromRequest($request->validated());
        $command = new CreateTaskCommand($request->user(), $taskData, [
            'api_version' => 'v2',
            'user_agent' => $request->header('User-Agent'),
            'ip_address' => $request->ip(),
            'created_via' => 'api_v2'
        ]);
        
        $task = $this->commandBus->dispatch($command);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
            'message' => 'Task created successfully',
            'version' => 'v2',
            'meta' => [
                'created_at' => $task->created_at->toISOString(),
                'estimated_completion' => $this->estimateCompletion($task),
            ]
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified task with enhanced details.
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
                'version' => 'v2',
                'meta' => [
                    'days_since_created' => $foundTask->created_at->diffInDays(now()),
                    'is_overdue' => $foundTask->due_date && $foundTask->due_date->isPast(),
                    'priority_score' => $this->calculatePriorityScore($foundTask),
                ]
            ]);
        } catch (\App\Exceptions\TaskNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v2',
                'error_code' => 'TASK_NOT_FOUND'
            ], $e->getCode());
        } catch (\App\Exceptions\UnauthorizedTaskAccessException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'version' => 'v2',
                'error_code' => 'UNAUTHORIZED_ACCESS'
            ], $e->getCode());
        }
    }

    /**
     * Get enhanced user task statistics.
     */
    public function stats(Request $request): JsonResponse
    {
        $query = new GetUserStatsQuery($request->user());
        $stats = $this->queryBus->ask($query);

        // Enhanced stats for V2
        $enhancedStats = array_merge($stats, [
            'productivity_score' => $this->calculateProductivityScore($request->user()),
            'completion_rate' => $this->calculateCompletionRate($request->user()),
            'average_completion_time' => $this->calculateAverageCompletionTime($request->user()),
        ]);

        return response()->json([
            'success' => true,
            'data' => $enhancedStats,
            'message' => 'Enhanced task statistics retrieved successfully',
            'version' => 'v2',
            'meta' => [
                'calculated_at' => now()->toISOString(),
                'period' => 'all_time',
            ]
        ]);
    }

    private function estimateCompletion(Task $task): ?string
    {
        if (!$task->due_date) {
            return null;
        }

        $priorityMultiplier = match ($task->priority) {
            'high' => 0.8,
            'medium' => 1.0,
            'low' => 1.2,
            default => 1.0,
        };

        $estimatedDays = $task->created_at->diffInDays($task->due_date) * $priorityMultiplier;
        
        return $task->created_at->addDays($estimatedDays)->toISOString();
    }

    private function calculatePriorityScore(Task $task): int
    {
        $baseScore = match ($task->priority) {
            'high' => 100,
            'medium' => 50,
            'low' => 25,
            default => 50,
        };

        // Adjust score based on due date proximity
        if ($task->due_date) {
            $daysUntilDue = now()->diffInDays($task->due_date, false);
            if ($daysUntilDue < 0) {
                $baseScore += 50; // Overdue bonus
            } elseif ($daysUntilDue <= 3) {
                $baseScore += 25; // Due soon bonus
            }
        }

        return $baseScore;
    }

    private function calculateProductivityScore($user): float
    {
        $totalTasks = $user->tasks()->count();
        $completedTasks = $user->tasks()->where('status', 'completed')->count();
        
        if ($totalTasks === 0) {
            return 0.0;
        }

        return round(($completedTasks / $totalTasks) * 100, 2);
    }

    private function calculateCompletionRate($user): float
    {
        $last30Days = now()->subDays(30);
        $recentTasks = $user->tasks()->where('created_at', '>=', $last30Days)->count();
        $recentCompleted = $user->tasks()
            ->where('created_at', '>=', $last30Days)
            ->where('status', 'completed')
            ->count();

        if ($recentTasks === 0) {
            return 0.0;
        }

        return round(($recentCompleted / $recentTasks) * 100, 2);
    }

    private function calculateAverageCompletionTime($user): ?float
    {
        $completedTasks = $user->tasks()
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->get();

        if ($completedTasks->isEmpty()) {
            return null;
        }

        $totalDays = $completedTasks->sum(function ($task) {
            return $task->created_at->diffInDays($task->completed_at);
        });

        return round($totalDays / $completedTasks->count(), 2);
    }
}