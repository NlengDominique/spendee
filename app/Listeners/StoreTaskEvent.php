<?php

namespace App\Listeners;

use App\Services\EventSourcingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class StoreTaskEvent implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private readonly EventSourcingService $eventSourcingService
    ) {}

    public function handle(object $event): void
    {
        // Determine event type and aggregate info
        $eventType = $this->getEventType($event);
        $aggregateId = $this->getAggregateId($event);
        
        if (!$eventType || !$aggregateId) {
            return;
        }

        // Store the event in the event store
        $this->eventSourcingService->storeEvent(
            aggregateType: 'task',
            aggregateId: $aggregateId,
            eventType: $eventType,
            eventData: $event->toArray(),
            metadata: [
                'user_agent' => request()->header('User-Agent'),
                'ip_address' => request()->ip(),
                'timestamp' => now()->toISOString(),
            ]
        );
    }

    private function getEventType(object $event): ?string
    {
        return match (get_class($event)) {
            \App\Events\TaskCreated::class => 'task.created',
            \App\Events\TaskUpdated::class => 'task.updated',
            \App\Events\TaskCompleted::class => 'task.completed',
            \App\Events\TaskDeleted::class => 'task.deleted',
            default => null,
        };
    }

    private function getAggregateId(object $event): ?string
    {
        return match (get_class($event)) {
            \App\Events\TaskCreated::class => (string) $event->task->id,
            \App\Events\TaskUpdated::class => (string) $event->task->id,
            \App\Events\TaskCompleted::class => (string) $event->task->id,
            \App\Events\TaskDeleted::class => (string) $event->taskId,
            default => null,
        };
    }
}
