<?php

namespace App\Listeners;

use App\Events\TaskCreated;
use App\Events\TaskUpdated;
use App\Events\TaskCompleted;
use App\Events\TaskDeleted;
use App\Events\TaskCreatedBroadcast;
use App\Events\TaskUpdatedBroadcast;
use App\Events\TaskCompletedBroadcast;
use App\Events\TaskDeletedBroadcast;
use Illuminate\Events\Dispatcher;

class BroadcastTaskEvents
{
    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            TaskCreated::class,
            [BroadcastTaskEvents::class, 'handleTaskCreated']
        );

        $events->listen(
            TaskUpdated::class,
            [BroadcastTaskEvents::class, 'handleTaskUpdated']
        );

        $events->listen(
            TaskCompleted::class,
            [BroadcastTaskEvents::class, 'handleTaskCompleted']
        );

        $events->listen(
            TaskDeleted::class,
            [BroadcastTaskEvents::class, 'handleTaskDeleted']
        );
    }

    /**
     * Handle task created events.
     */
    public function handleTaskCreated(TaskCreated $event): void
    {
        // Broadcast the event to real-time channels
        broadcast(new TaskCreatedBroadcast($event->task, $event->user));
    }

    /**
     * Handle task updated events.
     */
    public function handleTaskUpdated(TaskUpdated $event): void
    {
        // Broadcast the event to real-time channels
        broadcast(new TaskUpdatedBroadcast(
            $event->task, 
            $event->user, 
            $event->changes
        ));
    }

    /**
     * Handle task completed events.
     */
    public function handleTaskCompleted(TaskCompleted $event): void
    {
        // Broadcast the event to real-time channels
        broadcast(new TaskCompletedBroadcast($event->task, $event->user));
    }

    /**
     * Handle task deleted events.
     */
    public function handleTaskDeleted(TaskDeleted $event): void
    {
        // Broadcast the event to real-time channels
        broadcast(new TaskDeletedBroadcast(
            $event->taskId,
            $event->taskTitle,
            $event->user
        ));
    }
}