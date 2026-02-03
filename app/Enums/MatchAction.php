<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchAction: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'No action taken',
            self::Accepted => 'User accepted match',
            self::Declined => 'User declined match',
        };
    }
}
