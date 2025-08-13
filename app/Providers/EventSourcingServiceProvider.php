<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventSourcingServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     */
    protected array $listen = [
        \App\Events\TaskCreated::class => [
            \App\Listeners\StoreTaskEvent::class,
        ],
        \App\Events\TaskUpdated::class => [
            \App\Listeners\StoreTaskEvent::class,
        ],
        \App\Events\TaskCompleted::class => [
            \App\Listeners\StoreTaskEvent::class,
        ],
        \App\Events\TaskDeleted::class => [
            \App\Listeners\StoreTaskEvent::class,
        ],
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register event listeners
        foreach ($this->listen as $event => $listeners) {
            foreach ($listeners as $listener) {
                Event::listen($event, $listener);
            }
        }

        // Register job dispatching for task events
        Event::listen(\App\Events\TaskCreated::class, function ($event) {
            \App\Jobs\ProcessTaskCreation::dispatch($event->task, $event->user, $event->metadata)
                ->onQueue('task-processing');
        });

        // Schedule daily analytics processing
        $this->scheduleAnalyticsJobs();
    }

    private function scheduleAnalyticsJobs(): void
    {
        // In a real application, you would use Laravel's task scheduler
        // For now, we'll just log that these would be scheduled
        
        if (app()->environment('production')) {
            // These would be scheduled in app/Console/Kernel.php
            // $schedule->job(new ProcessTaskAnalytics(null, 'daily'))->daily();
            // $schedule->job(new ProcessTaskAnalytics(null, 'weekly'))->weekly();
            // $schedule->job(new ProcessTaskAnalytics(null, 'monthly'))->monthly();
        }
    }
}
