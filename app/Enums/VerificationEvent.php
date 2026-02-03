<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationEvent: string
{
    case TokenCreated = 'token_created';
    case TokenSent = 'token_sent';
    case TokenResent = 'token_resent';
    case AttemptSuccess = 'attempt_success';
    case AttemptFailed = 'attempt_failed';
    case TokenExpired = 'token_expired';
    case TokenExhausted = 'token_exhausted';
    case TokenInvalidated = 'token_invalidated';
    case LevelUpgraded = 'level_upgraded';

    public function label(): string
    {
        return match ($this) {
            self::TokenCreated => 'Token Created',
            self::TokenSent => 'Token Sent',
            self::TokenResent => 'Token Resent',
            self::AttemptSuccess => 'Verification Succeeded',
            self::AttemptFailed => 'Verification Failed',
            self::TokenExpired => 'Token Expired',
            self::TokenExhausted => 'Max Attempts Exceeded',
            self::TokenInvalidated => 'Token Invalidated',
            self::LevelUpgraded => 'Verification Level Upgraded',
        };
    }
}
