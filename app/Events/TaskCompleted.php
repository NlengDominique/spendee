<?php

namespace App\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCompleted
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
            'event_type' => 'task.completed',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'completed_at' => $this->task->completed_at?->toISOString(),
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}