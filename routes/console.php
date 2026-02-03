<?php

use App\Services\EscrowService;
use App\Services\MatchingService;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| Scheduled tasks for the SkillSwap platform.
|
*/

// Process expired escrows every hour
Schedule::call(function () {
    app(EscrowService::class)->processExpiredEscrows();
})->hourly()->name('process-expired-escrows');

// Process expired matches daily
Schedule::call(function () {
    app(MatchingService::class)->processExpiredMatches();
})->daily()->name('process-expired-matches');
