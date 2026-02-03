<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DisputeController;
use App\Http\Controllers\Api\V1\MatchController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SessionController;
use App\Http\Controllers\Api\V1\SkillController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserSkillController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| SkillSwap API v1 Routes
| Base URL: /api/v1
|
*/

Route::prefix('v1')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Authentication Routes (Public)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);

        // Email Verification Routes (Public)

        Route::prefix('verification/email')->group(function () {
            Route::post('verify', [AuthController::class, 'verifyEmail']);
            Route::post('resend', [AuthController::class, 'resendVerification']);
        });

        Route::middleware('auth:api')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('verification/status', [AuthController::class, 'verificationStatus']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Public Routes
    |--------------------------------------------------------------------------
    */

    // Categories
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{slug}', [CategoryController::class, 'show']);

    // Skills
    Route::get('skills', [SkillController::class, 'index']);
    Route::get('skills/{slug}', [SkillController::class, 'show']);
    Route::get('skills/{slug}/providers', [SkillController::class, 'providers']);

    // Search
    Route::get('search', [SearchController::class, 'search']);

    /*
    |--------------------------------------------------------------------------
    | Protected Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:api')->group(function () {

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index']);

        // Current User (defined BEFORE public users/{username} to avoid route conflict)
        Route::prefix('users/me')->group(function () {
            Route::get('/', [UserController::class, 'me']);
            Route::patch('/', [UserController::class, 'update']);
            Route::post('avatar', [UserController::class, 'uploadAvatar']);
            Route::delete('avatar', [UserController::class, 'deleteAvatar']);
            Route::post('change-password', [UserController::class, 'changePassword']);
            Route::post('deactivate', [UserController::class, 'deactivate']);
            Route::get('statistics', [UserController::class, 'statistics']);

            // User Skills
            Route::get('skills', [UserSkillController::class, 'index']);
            Route::post('skills', [UserSkillController::class, 'store']);
            Route::patch('skills/{id}', [UserSkillController::class, 'update']);
            Route::delete('skills/{id}', [UserSkillController::class, 'destroy']);

            // Availability
            Route::get('availability', [AvailabilityController::class, 'index']);
            Route::put('availability', [AvailabilityController::class, 'store']);
        });

        // Wallet
        Route::prefix('wallet')->group(function () {
            Route::get('/', [WalletController::class, 'show']);
            Route::get('transactions', [WalletController::class, 'transactions']);
            Route::get('transactions/{id}', [WalletController::class, 'transactionDetail']);
        });

        // Matching
        Route::prefix('matches')->group(function () {
            Route::get('/', [MatchController::class, 'index']);
            Route::post('/', [MatchController::class, 'store']);
            Route::post('search', [MatchController::class, 'search']);
            Route::post('{id}/respond', [MatchController::class, 'respond']);
        });

        // Sessions
        Route::prefix('sessions')->group(function () {
            Route::get('/', [SessionController::class, 'index']);
            Route::post('/', [SessionController::class, 'store']);
            Route::get('{id}', [SessionController::class, 'show']);
            Route::post('{id}/confirm', [SessionController::class, 'confirm']);
            Route::post('{id}/start', [SessionController::class, 'start']);
            Route::post('{id}/complete', [SessionController::class, 'complete']);
            Route::post('{id}/cancel', [SessionController::class, 'cancel']);
            Route::post('{id}/no-show', [SessionController::class, 'noShow']);
            Route::post('{id}/reschedule', [SessionController::class, 'reschedule']);

            // Session Reviews
            Route::get('{sessionId}/reviews', [ReviewController::class, 'index']);
            Route::post('{sessionId}/reviews', [ReviewController::class, 'store']);

            // Session Disputes
            Route::post('{sessionId}/disputes', [DisputeController::class, 'store']);
        });

        // Disputes
        Route::prefix('disputes')->group(function () {
            Route::get('/', [DisputeController::class, 'index']);
            Route::get('{id}', [DisputeController::class, 'show']);
            Route::post('{id}/messages', [DisputeController::class, 'addMessage']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::post('mark-read', [NotificationController::class, 'markRead']);
            Route::get('settings', [NotificationController::class, 'settings']);
            Route::patch('settings', [NotificationController::class, 'updateSettings']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Public User Profiles (defined AFTER protected /users/me to avoid conflict)
    |--------------------------------------------------------------------------
    */
    Route::get('users/{username}', [UserController::class, 'show']);
    Route::get('users/{username}/reviews', [UserController::class, 'reviews']);
    Route::get('users/{username}/availability', [AvailabilityController::class, 'showUser']);
});
