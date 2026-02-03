<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Frontend URL
    |--------------------------------------------------------------------------
    |
    | The base URL for the frontend application, used for generating
    | verification links and other frontend-facing URLs.
    |
    */
    'frontend_url' => env('FRONTEND_URL', env('APP_URL', 'http://localhost:3000')),

    /*
    |--------------------------------------------------------------------------
    | Platform Fee
    |--------------------------------------------------------------------------
    |
    | The percentage fee charged by the platform on each session transaction.
    | Applied to the teacher's earnings.
    |
    */
    'platform_fee_percentage' => env('PLATFORM_FEE_PERCENTAGE', 10),

    /*
    |--------------------------------------------------------------------------
    | Credit System
    |--------------------------------------------------------------------------
    |
    | Configuration for the credit system including bonuses and limits.
    |
    */
    'credits' => [
        'new_user_bonus' => env('NEW_USER_BONUS_CREDITS', 2.00),
        'email_verification_bonus' => env('EMAIL_VERIFICATION_BONUS', 0.50),
        'minimum_transaction' => 0.25, // 15 minutes minimum
        'decimal_precision' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Configuration
    |--------------------------------------------------------------------------
    */
    'sessions' => [
        'minimum_duration_minutes' => 15,
        'maximum_duration_minutes' => 480, // 8 hours
        'duration_increment_minutes' => 15,
        'max_advance_booking_days' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Escrow Configuration
    |--------------------------------------------------------------------------
    */
    'escrow' => [
        'auto_release_hours' => 48,
        'review_window_hours' => 24,
        'dispute_extension_days' => 14,
    ],

    /*
    |--------------------------------------------------------------------------
    | Match Configuration
    |--------------------------------------------------------------------------
    */
    'matching' => [
        'expiry_days' => 7,
        'daily_algorithm_matches' => 5,
        'minimum_score_threshold' => 0.5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limits
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'authentication' => [
            'attempts' => 10,
            'decay_minutes' => 1,
        ],
        'standard' => [
            'attempts' => 120,
            'decay_minutes' => 1,
        ],
        'search' => [
            'attempts' => 60,
            'decay_minutes' => 1,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Verification Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for email and phone verification including token expiry,
    | rate limits, and cooldown periods.
    |
    */
    'verification' => [
        'email' => [
            'expiry_hours' => env('VERIFICATION_EMAIL_EXPIRY_HOURS', 1),
            'max_attempts' => env('VERIFICATION_EMAIL_MAX_ATTEMPTS', 5),
            'resend_cooldown_minutes' => env('VERIFICATION_RESEND_COOLDOWN_MINUTES', 2),
            'daily_limit' => env('VERIFICATION_DAILY_LIMIT', 5),
        ],
        'phone' => [
            'expiry_minutes' => env('VERIFICATION_PHONE_EXPIRY_MINUTES', 10),
            'max_attempts' => env('VERIFICATION_PHONE_MAX_ATTEMPTS', 3),
            'resend_cooldown_minutes' => env('VERIFICATION_PHONE_RESEND_COOLDOWN_MINUTES', 1),
            'daily_limit' => env('VERIFICATION_PHONE_DAILY_LIMIT', 3),
        ],
    ],
];
