<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Contracts\TaskRepositoryInterface;
use App\Contracts\CacheServiceInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\TaskAuthorizationInterface;
use App\Repositories\TaskRepository;
use App\Services\CacheService;
use App\Services\AuthService;
use App\Services\TaskAuthorizationService;
use PragmaRX\Google2FA\Google2FA;

class CleanArchitectureServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     */
    public array $bindings = [
        TaskRepositoryInterface::class => TaskRepository::class,
        CacheServiceInterface::class => CacheService::class,
        AuthServiceInterface::class => AuthService::class,
        TaskAuthorizationInterface::class => TaskAuthorizationService::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        // Register Google2FA as singleton
        $this->app->singleton(Google2FA::class, function () {
            return new Google2FA();
        });

        // Register Event Sourcing Service
        $this->app->singleton(\App\Services\EventSourcingService::class);

        // Register CQRS Buses
        $this->app->singleton(\App\CQRS\CommandBus::class);
        $this->app->singleton(\App\CQRS\QueryBus::class);

        // Register all interface bindings
        foreach ($this->bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
