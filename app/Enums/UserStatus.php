<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case Banned = 'banned';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Normal operational state',
            self::Inactive => 'User-initiated deactivation',
            self::Suspended => 'Admin-imposed restriction',
            self::Banned => 'Permanent removal',
            self::Pending => 'Awaiting email verification',
        };
    }

    public function canLogin(): bool
    {
        return match ($this) {
            self::Active => true,
            self::Pending => true,
            default => false,
        };
    }
}
