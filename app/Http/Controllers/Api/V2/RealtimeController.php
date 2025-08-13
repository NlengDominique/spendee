<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Events\TaskReminderBroadcast;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;

class RealtimeController extends Controller
{
    /**
     * Get broadcasting authentication for private channels
     */
    public function authenticate(Request $request): JsonResponse
    {
        return response()->json(
            Broadcast::auth($request)
        );
    }

    /**
     * Get real-time connection status
     */
    public function status(): JsonResponse
    {
        $user = Auth::user();
        
        return response()->json([
            'status' => 'connected',
            'user_id' => $user->id,
            'channels' => [
                'user' => "user.{$user->id}",
                'tasks' => 'tasks',
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Send a test real-time notification
     */
    public function testNotification(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        // Get a random task for testing
        $task = $user->tasks()->inRandomOrder()->first();
        
        if (!$task) {
            return response()->json([
                'error' => 'No tasks found for testing'
            ], 404);
        }

        // Broadcast a test reminder
        broadcast(new TaskReminderBroadcast($task, $user, 'due_soon'));

        return response()->json([
            'message' => 'Test notification sent',
            'task_id' => $task->id,
            'task_title' => $task->title,
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get active channels for the authenticated user
     */
    public function channels(): JsonResponse
    {
        $user = Auth::user();
        
        $userTasks = $user->tasks()->pluck('id')->toArray();
        
        return response()->json([
            'channels' => [
                'user' => "user.{$user->id}",
                'tasks' => 'tasks',
                'task_channels' => array_map(
                    fn($id) => "task.{$id}",
                    $userTasks
                ),
            ],
            'total_task_channels' => count($userTasks),
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get real-time statistics
     */
    public function stats(): JsonResponse
    {
        $user = Auth::user();
        
        return response()->json([
            'realtime_stats' => [
                'connected_channels' => [
                    'user_channel' => "user.{$user->id}",
                    'tasks_channel' => 'tasks',
                    'task_specific_channels' => $user->tasks()->count(),
                ],
                'events_available' => [
                    'task.created',
                    'task.updated', 
                    'task.completed',
                    'task.deleted',
                    'task.reminder',
                ],
                'broadcasting_driver' => config('broadcasting.default'),
                'connection_status' => 'active',
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }
}