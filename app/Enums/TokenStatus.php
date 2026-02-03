<?php

declare(strict_types=1);

namespace App\Enums;

enum TokenStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Expired = 'expired';
    case Exhausted = 'exhausted';
    case Invalidated = 'invalidated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Verified => 'Verified',
            self::Expired => 'Expired',
            self::Exhausted => 'Exhausted',
            self::Invalidated => 'Invalidated',
        };
    }

    public function isUsable(): bool
    {
        return $this === self::Pending;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Verified, self::Expired, self::Exhausted, self::Invalidated]);
    }
}
