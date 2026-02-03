<?php

declare(strict_types=1);

namespace App\Enums;

enum DisputeReason: string
{
    case NoShow = 'no_show';
    case PoorQuality = 'poor_quality';
    case Incomplete = 'incomplete';
    case Misconduct = 'misconduct';
    case TechnicalIssues = 'technical_issues';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NoShow => 'Other party didn\'t attend',
            self::PoorQuality => 'Session didn\'t meet expectations',
            self::Incomplete => 'Session ended prematurely',
            self::Misconduct => 'Inappropriate behavior',
            self::TechnicalIssues => 'Platform/connection problems',
            self::Other => 'Other reason',
        };
    }
}
