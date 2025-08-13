<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ProcessTaskCreation implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $maxExceptions = 2;
    public int $timeout = 120;

    public function __construct(
        public readonly Task $task,
        public readonly User $user,
        public readonly array $metadata = []
    ) {}

    public function handle(CacheService $cacheService): void
    {
        Log::info('Processing task creation', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'metadata' => $this->metadata
        ]);

        try {
            // 1. Update user statistics cache
            $this->updateUserStatistics($cacheService);

            // 2. Send notification if task is high priority
            if ($this->task->priority === 'high') {
                $this->sendHighPriorityNotification();
            }

            // 3. Schedule reminder if task has due date
            if ($this->task->due_date) {
                $this->scheduleTaskReminder();
            }

            // 4. Update productivity metrics
            $this->updateProductivityMetrics();

            // 5. Log analytics event
            $this->logAnalyticsEvent();

            Log::info('Task creation processing completed', [
                'task_id' => $this->task->id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process task creation', [
                'task_id' => $this->task->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    private function updateUserStatistics(CacheService $cacheService): void
    {
        // Invalidate user stats cache to force recalculation
        $cacheService->forget("user_stats_{$this->user->id}");
        
        Log::debug('User statistics cache invalidated', [
            'user_id' => $this->user->id
        ]);
    }

    private function sendHighPriorityNotification(): void
    {
        // In a real application, you would send email/SMS/push notification
        Log::info('High priority task notification sent', [
            'task_id' => $this->task->id,
            'user_email' => $this->user->email,
            'task_title' => $this->task->title
        ]);

        // Example: Send email notification
        // Mail::to($this->user->email)->send(new HighPriorityTaskCreated($this->task));
    }

    private function scheduleTaskReminder(): void
    {
        $reminderTime = $this->task->due_date->subDay();
        
        if ($reminderTime->isFuture()) {
            SendTaskReminder::dispatch($this->task, $this->user)
                ->delay($reminderTime);

            Log::info('Task reminder scheduled', [
                'task_id' => $this->task->id,
                'reminder_time' => $reminderTime->toISOString()
            ]);
        }
    }

    private function updateProductivityMetrics(): void
    {
        // Update user productivity metrics
        $totalTasks = $this->user->tasks()->count();
        $completedTasks = $this->user->tasks()->where('status', 'completed')->count();
        
        $productivityScore = $totalTasks > 0 ? ($completedTasks / $totalTasks) * 100 : 0;

        Log::info('Productivity metrics updated', [
            'user_id' => $this->user->id,
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'productivity_score' => $productivityScore
        ]);
    }

    private function logAnalyticsEvent(): void
    {
        // Log analytics event for business intelligence
        Log::channel('analytics')->info('task_created', [
            'event_type' => 'task_created',
            'user_id' => $this->user->id,
            'task_id' => $this->task->id,
            'priority' => $this->task->priority,
            'has_due_date' => !is_null($this->task->due_date),
            'created_via' => $this->metadata['created_via'] ?? 'unknown',
            'timestamp' => now()->toISOString(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessTaskCreation job failed', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
