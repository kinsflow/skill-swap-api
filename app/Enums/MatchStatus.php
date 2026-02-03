<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Expired = 'expired';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting responses',
            self::Accepted => 'Both parties accepted',
            self::Declined => 'One or both declined',
            self::Expired => 'No response before deadline',
            self::Converted => 'Converted to session',
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Accepted, self::Declined, self::Expired, self::Converted => true,
            default => false,
        };
    }
}
