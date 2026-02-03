<?php

declare(strict_types=1);

namespace App\Enums;

enum DisputeResolution: string
{
    case FullRefund = 'full_refund';
    case PartialRefund = 'partial_refund';
    case NoRefund = 'no_refund';
    case Split = 'split';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::FullRefund => '100% refund to learner',
            self::PartialRefund => 'Partial refund to learner',
            self::NoRefund => 'Teacher keeps full payment',
            self::Split => 'Custom split between parties',
            self::Dismissed => 'Dispute invalid/closed',
        };
    }

    public function learnerPercentage(): float
    {
        return match ($this) {
            self::FullRefund => 100.0,
            self::PartialRefund => 50.0,
            self::NoRefund => 0.0,
            self::Split => 50.0,
            self::Dismissed => 0.0,
        };
    }
}
