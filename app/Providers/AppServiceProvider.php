<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register services as singletons
        $this->app->singleton(\App\Services\CreditEngine::class);
        $this->app->singleton(\App\Services\EscrowService::class);
        $this->app->singleton(\App\Services\MatchingService::class);
        $this->app->singleton(\App\Services\SessionService::class);
        $this->app->singleton(\App\Services\ReviewService::class);
        $this->app->singleton(\App\Services\ReputationService::class);
        $this->app->singleton(\App\Services\VerificationService::class);
    }

    public function boot(): void
    {
        //
    }
}
