<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// User-specific private channel
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// General tasks channel (for team/admin users)
Broadcast::channel('tasks', function ($user) {
    // In a real app, you might check user permissions here
    return $user !== null;
});

// Specific task channel
Broadcast::channel('task.{taskId}', function ($user, $taskId) {
    // Check if user has access to this specific task
    return $user->tasks()->where('id', $taskId)->exists();
});

// Presence channel for online users (optional)
Broadcast::channel('online', function ($user) {
    return [
        'id' => $user->id,
        'name' => $user->name,
    ];
});