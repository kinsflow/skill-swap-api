<?php

declare(strict_types=1);

namespace App\Enums;

enum ProficiencyLevel: string
{
    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';
    case Expert = 'expert';

    public function label(): string
    {
        return match ($this) {
            self::Beginner => 'Limited experience (0-1 years)',
            self::Intermediate => 'Moderate experience (1-3 years)',
            self::Advanced => 'Significant experience (3-5 years)',
            self::Expert => 'Extensive experience (5+ years)',
        };
    }

    public function minHourlyRate(): float
    {
        return match ($this) {
            self::Beginner => 0.50,
            self::Intermediate => 1.00,
            self::Advanced => 1.50,
            self::Expert => 2.00,
        };
    }

    public function maxHourlyRate(): float
    {
        return match ($this) {
            self::Beginner => 2.00,
            self::Intermediate => 3.00,
            self::Advanced => 4.00,
            self::Expert => 5.00,
        };
    }

    public function defaultHourlyRate(): float
    {
        return match ($this) {
            self::Beginner => 1.00,
            self::Intermediate => 1.50,
            self::Advanced => 2.00,
            self::Expert => 3.00,
        };
    }
}
