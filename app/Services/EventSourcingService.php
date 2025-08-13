<?php

namespace App\Services;

use App\Models\EventStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class EventSourcingService
{
    public function storeEvent(
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        array $eventData,
        array $metadata = []
    ): EventStore {
        return DB::transaction(function () use ($aggregateType, $aggregateId, $eventType, $eventData, $metadata) {
            // Get the next version number
            $lastVersion = EventStore::forAggregate($aggregateType, $aggregateId)
                ->max('version') ?? 0;

            return EventStore::create([
                'aggregate_type' => $aggregateType,
                'aggregate_id' => $aggregateId,
                'event_type' => $eventType,
                'event_data' => $eventData,
                'metadata' => $metadata,
                'version' => $lastVersion + 1,
                'occurred_at' => now(),
            ]);
        });
    }

    public function getEventsForAggregate(
        string $aggregateType,
        string $aggregateId,
        int $fromVersion = 0
    ): Collection {
        return EventStore::forAggregate($aggregateType, $aggregateId)
            ->afterVersion($fromVersion)
            ->get();
    }

    public function getEventsByType(string $eventType, int $limit = 100): Collection
    {
        return EventStore::byEventType($eventType)
            ->orderBy('occurred_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getEventsAfterTimestamp(\DateTimeInterface $timestamp): Collection
    {
        return EventStore::where('occurred_at', '>', $timestamp)
            ->orderBy('occurred_at')
            ->get();
    }

    public function replayEvents(string $aggregateType, string $aggregateId): array
    {
        $events = $this->getEventsForAggregate($aggregateType, $aggregateId);
        
        $state = [];
        foreach ($events as $event) {
            $state = $this->applyEvent($state, $event);
        }

        return $state;
    }

    private function applyEvent(array $state, EventStore $event): array
    {
        switch ($event->event_type) {
            case 'task.created':
                return array_merge($state, $event->event_data['task_data'] ?? []);
                
            case 'task.updated':
                return array_merge($state, $event->event_data['updated_data'] ?? []);
                
            case 'task.completed':
                return array_merge($state, [
                    'status' => 'completed',
                    'completed_at' => $event->event_data['completed_at'] ?? null,
                ]);
                
            case 'task.deleted':
                return array_merge($state, ['deleted' => true]);
                
            default:
                return $state;
        }
    }
}