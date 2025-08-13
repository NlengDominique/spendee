<?php

namespace App\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Task $task,
        public readonly User $user,
        public readonly array $originalData,
        public readonly array $updatedData,
        public readonly array $metadata = []
    ) {}

    public function toArray(): array
    {
        return [
            'event_type' => 'task.updated',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'original_data' => $this->originalData,
            'updated_data' => $this->updatedData,
            'metadata' => $this->metadata,
            'occurred_at' => now()->toISOString(),
        ];
    }
}