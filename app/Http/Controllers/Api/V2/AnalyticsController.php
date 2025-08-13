<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\EventStore;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get analytics data for the authenticated user.
     */
    public function getAnalytics(Request $request): JsonResponse
    {
        $user = $request->user();
        $period = $request->get('period', 'week'); // day, week, month

        $analytics = match ($period) {
            'day' => $this->getDailyAnalytics($user),
            'week' => $this->getWeeklyAnalytics($user),
            'month' => $this->getMonthlyAnalytics($user),
            default => $this->getWeeklyAnalytics($user),
        };

        return response()->json([
            'success' => true,
            'data' => $analytics,
            'message' => 'Analytics data retrieved successfully',
            'version' => 'v2',
            'meta' => [
                'period' => $period,
                'generated_at' => now()->toISOString(),
            ]
        ]);
    }

    private function getDailyAnalytics($user): array
    {
        $today = now()->startOfDay();
        $yesterday = now()->subDay()->startOfDay();

        return [
            'period' => 'daily',
            'tasks_created_today' => $user->tasks()->whereDate('created_at', $today)->count(),
            'tasks_completed_today' => $user->tasks()->whereDate('completed_at', $today)->count(),
            'productivity_score' => $this->calculateDailyProductivity($user, $today),
            'events_today' => EventStore::where('aggregate_type', 'task')
                ->whereDate('occurred_at', $today)
                ->count(),
            'comparison_with_yesterday' => [
                'tasks_created' => $this->getComparisonData($user, 'created_at', $today, $yesterday),
                'tasks_completed' => $this->getComparisonData($user, 'completed_at', $today, $yesterday),
            ],
        ];
    }

    private function getWeeklyAnalytics($user): array
    {
        $thisWeek = now()->startOfWeek();
        $lastWeek = now()->subWeek()->startOfWeek();

        return [
            'period' => 'weekly',
            'tasks_created_this_week' => $user->tasks()->where('created_at', '>=', $thisWeek)->count(),
            'tasks_completed_this_week' => $user->tasks()->where('completed_at', '>=', $thisWeek)->count(),
            'weekly_productivity' => $this->calculateWeeklyProductivity($user, $thisWeek),
            'daily_breakdown' => $this->getDailyBreakdown($user, $thisWeek),
            'priority_distribution' => $this->getPriorityDistribution($user, $thisWeek),
        ];
    }

    private function getMonthlyAnalytics($user): array
    {
        $thisMonth = now()->startOfMonth();

        return [
            'period' => 'monthly',
            'tasks_created_this_month' => $user->tasks()->where('created_at', '>=', $thisMonth)->count(),
            'tasks_completed_this_month' => $user->tasks()->where('completed_at', '>=', $thisMonth)->count(),
            'monthly_trends' => $this->getMonthlyTrends($user, $thisMonth),
            'completion_rate_trend' => $this->getCompletionRateTrend($user, $thisMonth),
            'average_completion_time' => $this->getAverageCompletionTime($user, $thisMonth),
        ];
    }

    private function calculateDailyProductivity($user, $date): float
    {
        $created = $user->tasks()->whereDate('created_at', $date)->count();
        $completed = $user->tasks()->whereDate('completed_at', $date)->count();

        return $created > 0 ? round(($completed / $created) * 100, 2) : 0.0;
    }

    private function calculateWeeklyProductivity($user, $weekStart): float
    {
        $weekEnd = $weekStart->copy()->endOfWeek();
        $created = $user->tasks()->whereBetween('created_at', [$weekStart, $weekEnd])->count();
        $completed = $user->tasks()->whereBetween('completed_at', [$weekStart, $weekEnd])->count();

        return $created > 0 ? round(($completed / $created) * 100, 2) : 0.0;
    }

    private function getComparisonData($user, $dateField, $currentPeriod, $previousPeriod): array
    {
        $current = $user->tasks()->whereDate($dateField, $currentPeriod)->count();
        $previous = $user->tasks()->whereDate($dateField, $previousPeriod)->count();
        
        $change = $previous > 0 ? round((($current - $previous) / $previous) * 100, 2) : 0;

        return [
            'current' => $current,
            'previous' => $previous,
            'change_percentage' => $change,
            'trend' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'stable'),
        ];
    }

    private function getDailyBreakdown($user, $weekStart): array
    {
        $breakdown = [];
        
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);
            $breakdown[] = [
                'date' => $date->toDateString(),
                'day_name' => $date->format('l'),
                'tasks_created' => $user->tasks()->whereDate('created_at', $date)->count(),
                'tasks_completed' => $user->tasks()->whereDate('completed_at', $date)->count(),
            ];
        }

        return $breakdown;
    }

    private function getPriorityDistribution($user, $startDate): array
    {
        return $user->tasks()
            ->where('created_at', '>=', $startDate)
            ->selectRaw('priority, COUNT(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();
    }

    private function getMonthlyTrends($user, $monthStart): array
    {
        $monthEnd = $monthStart->copy()->endOfMonth();
        
        return [
            'total_tasks' => $user->tasks()->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'completed_tasks' => $user->tasks()->whereBetween('completed_at', [$monthStart, $monthEnd])->count(),
            'high_priority_tasks' => $user->tasks()
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->where('priority', 'high')
                ->count(),
        ];
    }

    private function getCompletionRateTrend($user, $monthStart): array
    {
        $weeks = [];
        $currentWeek = $monthStart->copy()->startOfWeek();
        
        while ($currentWeek->month === $monthStart->month) {
            $weekEnd = $currentWeek->copy()->endOfWeek();
            $created = $user->tasks()->whereBetween('created_at', [$currentWeek, $weekEnd])->count();
            $completed = $user->tasks()->whereBetween('completed_at', [$currentWeek, $weekEnd])->count();
            
            $weeks[] = [
                'week_start' => $currentWeek->toDateString(),
                'completion_rate' => $created > 0 ? round(($completed / $created) * 100, 2) : 0.0,
            ];
            
            $currentWeek->addWeek();
        }

        return $weeks;
    }

    private function getAverageCompletionTime($user, $monthStart): ?float
    {
        $monthEnd = $monthStart->copy()->endOfMonth();
        $completedTasks = $user->tasks()
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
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
}