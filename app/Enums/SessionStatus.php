<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting confirmation',
            self::Confirmed => 'Both parties confirmed',
            self::InProgress => 'Session currently active',
            self::Completed => 'Session finished successfully',
            self::Cancelled => 'Session cancelled before start',
            self::Disputed => 'Under dispute resolution',
            self::NoShow => 'One party failed to attend',
        };
    }

    public function canTransitionTo(self $newStatus): bool
    {
        return match ($this) {
            self::Pending => in_array($newStatus, [self::Confirmed, self::Cancelled]),
            self::Confirmed => in_array($newStatus, [self::InProgress, self::Cancelled, self::NoShow]),
            self::InProgress => in_array($newStatus, [self::Completed, self::Cancelled]),
            self::Completed => in_array($newStatus, [self::Disputed]),
            self::Cancelled, self::NoShow => false,
            self::Disputed => false,
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::Pending, self::Confirmed, self::InProgress => true,
            default => false,
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Completed, self::Cancelled, self::NoShow => true,
            default => false,
        };
    }
}
