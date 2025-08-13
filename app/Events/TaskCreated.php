<?php

namespace App\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Task $task,
        public readonly User $user,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'event_type' => 'task.created',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'task_data' => [
                'title' => $this->task->title,
                'description' => $this->task->description,
                'priority' => $this->task->priority,
                'due_date' => $this->task->due_date?->toISOString(),
            ],
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}