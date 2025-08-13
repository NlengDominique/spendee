<?php

namespace App\Jobs;

use App\Events\TaskReminderBroadcast;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendTaskReminder implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public readonly Task $task,
        public readonly User $user
    ) {}

    public function handle(): void
    {
        // Check if task still exists and is not completed
        $currentTask = Task::find($this->task->id);
        
        if (!$currentTask || $currentTask->status === 'completed') {
            Log::info('Task reminder skipped - task completed or deleted', [
                'task_id' => $this->task->id
            ]);
            return;
        }

        // Check if task is due tomorrow
        if (!$currentTask->due_date || !$currentTask->due_date->isTomorrow()) {
            Log::info('Task reminder skipped - due date changed', [
                'task_id' => $this->task->id,
                'current_due_date' => $currentTask->due_date?->toISOString()
            ]);
            return;
        }

        try {
            $this->sendReminderNotification($currentTask);
            
            Log::info('Task reminder sent successfully', [
                'task_id' => $currentTask->id,
                'user_id' => $this->user->id,
                'due_date' => $currentTask->due_date->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send task reminder', [
                'task_id' => $currentTask->id,
                'user_id' => $this->user->id,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    private function sendReminderNotification(Task $task): void
    {
        // Determine reminder type based on due date
        $reminderType = 'due_soon';
        if ($task->due_date && $task->due_date->isPast()) {
            $reminderType = 'overdue';
        }

        // Broadcast real-time reminder notification
        broadcast(new TaskReminderBroadcast($task, $this->user, $reminderType));
        
        Log::channel('notifications')->info('Task reminder notification', [
            'type' => 'task_reminder',
            'user_id' => $this->user->id,
            'user_email' => $this->user->email,
            'task_id' => $task->id,
            'task_title' => $task->title,
            'due_date' => $task->due_date->toISOString(),
            'priority' => $task->priority,
            'reminder_type' => $reminderType,
            'message' => "Reminder: Your task '{$task->title}' is due tomorrow ({$task->due_date->format('Y-m-d')})"
        ]);

        // Example implementations:
        // 1. Email notification
        // Mail::to($this->user->email)->send(new TaskReminderMail($task));
        
        // 2. Push notification
        // $this->user->notify(new TaskReminderNotification($task));
        
        // 3. SMS notification
        // SMS::send($this->user->phone, "Reminder: Task '{$task->title}' is due tomorrow!");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SendTaskReminder job failed', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'error' => $exception->getMessage()
        ]);
    }
}
