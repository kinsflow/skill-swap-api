<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationType: string
{
    case Email = 'email';
    case Phone = 'phone';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Phone',
        };
    }
}
