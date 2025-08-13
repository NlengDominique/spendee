<?php

namespace App\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskReminderBroadcast implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Task $task,
        public User $user,
        public string $reminderType = 'due_soon'
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->user->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'task.reminder';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        $messages = [
            'due_soon' => "Task '{$this->task->title}' is due soon!",
            'overdue' => "Task '{$this->task->title}' is overdue!",
            'daily_summary' => "You have pending tasks to review.",
        ];

        return [
            'task' => [
                'id' => $this->task->id,
                'title' => $this->task->title,
                'due_date' => $this->task->due_date?->toISOString(),
                'priority' => $this->task->priority,
            ],
            'reminder_type' => $this->reminderType,
            'message' => $messages[$this->reminderType] ?? 'Task reminder',
            'timestamp' => now()->toISOString(),
            'event_type' => 'task_reminder',
            'urgency' => $this->reminderType === 'overdue' ? 'high' : 'medium',
        ];
    }
}