<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationLevel: string
{
    case Unverified = 'unverified';
    case EmailVerified = 'email_verified';
    case PhoneVerified = 'phone_verified';

    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Unverified',
            self::EmailVerified => 'Email Verified',
            self::PhoneVerified => 'Phone Verified',
        };
    }

    public function canTrade(): bool
    {
        return $this !== self::Unverified;
    }

    public function hasPriorityMatching(): bool
    {
        return $this === self::PhoneVerified;
    }
}
