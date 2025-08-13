<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProcessTaskAnalytics implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300; // 5 minutes

    public function __construct(
        public readonly ?int $userId = null,
        public readonly string $period = 'daily'
    ) {}

    public function handle(): void
    {
        Log::info('Processing task analytics', [
            'user_id' => $this->userId,
            'period' => $this->period
        ]);

        try {
            match ($this->period) {
                'daily' => $this->processDailyAnalytics(),
                'weekly' => $this->processWeeklyAnalytics(),
                'monthly' => $this->processMonthlyAnalytics(),
                default => $this->processDailyAnalytics(),
            };

            Log::info('Task analytics processing completed', [
                'period' => $this->period
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process task analytics', [
                'period' => $this->period,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    private function processDailyAnalytics(): void
    {
        $yesterday = now()->subDay();
        
        $analytics = [
            'date' => $yesterday->toDateString(),
            'total_tasks_created' => Task::whereDate('created_at', $yesterday)->count(),
            'total_tasks_completed' => Task::whereDate('completed_at', $yesterday)->count(),
            'high_priority_tasks' => Task::whereDate('created_at', $yesterday)
                ->where('priority', 'high')->count(),
            'overdue_tasks' => Task::where('due_date', '<', $yesterday)
                ->where('status', 'pending')->count(),
            'user_activity' => $this->getUserActivityStats($yesterday),
            'completion_rate' => $this->calculateCompletionRate($yesterday),
        ];

        $this->storeAnalytics('daily', $analytics);
    }

    private function processWeeklyAnalytics(): void
    {
        $lastWeek = now()->subWeek();
        $weekStart = $lastWeek->startOfWeek();
        $weekEnd = $lastWeek->endOfWeek();

        $analytics = [
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'total_tasks_created' => Task::whereBetween('created_at', [$weekStart, $weekEnd])->count(),
            'total_tasks_completed' => Task::whereBetween('completed_at', [$weekStart, $weekEnd])->count(),
            'average_completion_time' => $this->calculateAverageCompletionTime($weekStart, $weekEnd),
            'most_productive_day' => $this->getMostProductiveDay($weekStart, $weekEnd),
            'priority_distribution' => $this->getPriorityDistribution($weekStart, $weekEnd),
        ];

        $this->storeAnalytics('weekly', $analytics);
    }

    private function processMonthlyAnalytics(): void
    {
        $lastMonth = now()->subMonth();
        $monthStart = $lastMonth->startOfMonth();
        $monthEnd = $lastMonth->endOfMonth();

        $analytics = [
            'month' => $monthStart->format('Y-m'),
            'total_tasks_created' => Task::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'total_tasks_completed' => Task::whereBetween('completed_at', [$monthStart, $monthEnd])->count(),
            'user_growth' => User::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'top_performers' => $this->getTopPerformers($monthStart, $monthEnd),
            'task_trends' => $this->getTaskTrends($monthStart, $monthEnd),
        ];

        $this->storeAnalytics('monthly', $analytics);
    }

    private function getUserActivityStats($date): array
    {
        return [
            'active_users' => User::whereHas('tasks', function ($query) use ($date) {
                $query->whereDate('created_at', $date);
            })->count(),
            'new_users' => User::whereDate('created_at', $date)->count(),
        ];
    }

    private function calculateCompletionRate($date): float
    {
        $created = Task::whereDate('created_at', $date)->count();
        $completed = Task::whereDate('completed_at', $date)->count();

        return $created > 0 ? round(($completed / $created) * 100, 2) : 0.0;
    }

    private function calculateAverageCompletionTime($startDate, $endDate): ?float
    {
        $completedTasks = Task::whereBetween('completed_at', [$startDate, $endDate])
            ->whereNotNull('completed_at')
            ->get();

        if ($completedTasks->isEmpty()) {
            return null;
        }

        $totalHours = $completedTasks->sum(function ($task) {
            return $task->created_at->diffInHours($task->completed_at);
        });

        return round($totalHours / $completedTasks->count(), 2);
    }

    private function getMostProductiveDay($startDate, $endDate): array
    {
        $dailyCompletions = Task::whereBetween('completed_at', [$startDate, $endDate])
            ->selectRaw('DATE(completed_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('count', 'desc')
            ->first();

        return $dailyCompletions ? [
            'date' => $dailyCompletions->date,
            'completed_tasks' => $dailyCompletions->count
        ] : [];
    }

    private function getPriorityDistribution($startDate, $endDate): array
    {
        return Task::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('priority, COUNT(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();
    }

    private function getTopPerformers($startDate, $endDate): array
    {
        return User::withCount(['tasks as completed_tasks' => function ($query) use ($startDate, $endDate) {
            $query->whereBetween('completed_at', [$startDate, $endDate]);
        }])
        ->having('completed_tasks', '>', 0)
        ->orderBy('completed_tasks', 'desc')
        ->limit(10)
        ->get(['id', 'name', 'completed_tasks'])
        ->toArray();
    }

    private function getTaskTrends($startDate, $endDate): array
    {
        $dailyCreated = Task::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as created')
            ->groupBy('date')
            ->pluck('created', 'date')
            ->toArray();

        $dailyCompleted = Task::whereBetween('completed_at', [$startDate, $endDate])
            ->selectRaw('DATE(completed_at) as date, COUNT(*) as completed')
            ->groupBy('date')
            ->pluck('completed', 'date')
            ->toArray();

        return [
            'daily_created' => $dailyCreated,
            'daily_completed' => $dailyCompleted,
        ];
    }

    private function storeAnalytics(string $type, array $data): void
    {
        // In a real application, you would store this in a dedicated analytics table
        // or send to an analytics service like Google Analytics, Mixpanel, etc.
        
        Log::channel('analytics')->info("task_analytics_{$type}", [
            'type' => $type,
            'data' => $data,
            'processed_at' => now()->toISOString(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessTaskAnalytics job failed', [
            'period' => $this->period,
            'user_id' => $this->userId,
            'error' => $exception->getMessage()
        ]);
    }
}
