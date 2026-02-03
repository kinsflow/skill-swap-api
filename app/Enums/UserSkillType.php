<?php

declare(strict_types=1);

namespace App\Enums;

enum UserSkillType: string
{
    case Offer = 'offer';
    case Request = 'request';

    public function label(): string
    {
        return match ($this) {
            self::Offer => 'User can teach this skill',
            self::Request => 'User wants to learn this skill',
        };
    }
}
