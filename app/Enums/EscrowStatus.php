<?php

declare(strict_types=1);

namespace App\Enums;

enum EscrowStatus: string
{
    case Pending = 'pending';
    case Held = 'held';
    case Released = 'released';
    case Refunded = 'refunded';
    case Partial = 'partial';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Hold created, awaiting session',
            self::Held => 'Credits actively held',
            self::Released => 'Credits transferred to payee',
            self::Refunded => 'Credits returned to payer',
            self::Partial => 'Partially released (dispute resolution)',
            self::Expired => 'Auto-released after timeout',
        };
    }

    public function isActive(): bool
    {
        return match ($this) {
            self::Pending, self::Held => true,
            default => false,
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Released, self::Refunded, self::Partial, self::Expired => true,
            default => false,
        };
    }
}
