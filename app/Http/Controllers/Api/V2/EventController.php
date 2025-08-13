<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Services\EventSourcingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function __construct(
        private readonly EventSourcingService $eventSourcingService
    ) {}

    /**
     * Get events for a specific task.
     */
    public function getTaskEvents(Request $request, int $taskId): JsonResponse
    {
        $events = $this->eventSourcingService->getEventsForAggregate('task', (string) $taskId);

        return response()->json([
            'success' => true,
            'data' => $events,
            'message' => 'Task events retrieved successfully',
            'version' => 'v2'
        ]);
    }

    /**
     * Get events for a specific user.
     */
    public function getUserEvents(Request $request, int $userId): JsonResponse
    {
        // Only allow users to see their own events
        if ($request->user()->id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to user events',
                'version' => 'v2'
            ], 403);
        }

        $events = $this->eventSourcingService->getEventsForAggregate('user', (string) $userId);

        return response()->json([
            'success' => true,
            'data' => $events,
            'message' => 'User events retrieved successfully',
            'version' => 'v2'
        ]);
    }

    /**
     * Replay events for an aggregate.
     */
    public function replayEvents(Request $request, string $aggregateType, string $aggregateId): JsonResponse
    {
        try {
            $state = $this->eventSourcingService->replayEvents($aggregateType, $aggregateId);

            return response()->json([
                'success' => true,
                'data' => [
                    'aggregate_type' => $aggregateType,
                    'aggregate_id' => $aggregateId,
                    'replayed_state' => $state
                ],
                'message' => 'Events replayed successfully',
                'version' => 'v2'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to replay events: ' . $e->getMessage(),
                'version' => 'v2'
            ], 500);
        }
    }
}