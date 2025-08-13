<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskDeleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $taskId,
        public readonly User $user,
        public readonly array $taskData,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'event_type' => 'task.deleted',
            'task_id' => $this->taskId,
            'user_id' => $this->user->id,
            'task_data' => $this->taskData,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}