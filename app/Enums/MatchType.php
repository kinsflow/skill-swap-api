<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchType: string
{
    case Algorithm = 'algorithm';
    case Search = 'search';
    case Direct = 'direct';
    case Mutual = 'mutual';

    public function label(): string
    {
        return match ($this) {
            self::Algorithm => 'System-generated recommendation',
            self::Search => 'Result of user search',
            self::Direct => 'User-to-user direct request',
            self::Mutual => 'Both users expressed interest',
        };
    }
}
