<?php

declare(strict_types=1);

namespace App\Enums;

enum DisputeStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case AwaitingResponse = 'awaiting_response';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Newly created',
            self::UnderReview => 'Being investigated',
            self::AwaitingResponse => 'Waiting for party response',
            self::Resolved => 'Final decision made',
            self::Closed => 'Administratively closed',
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Resolved, self::Closed => true,
            default => false,
        };
    }
}
