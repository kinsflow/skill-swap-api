<?php

declare(strict_types=1);

namespace App\Enums;

enum ReviewerRole: string
{
    case Teacher = 'teacher';
    case Learner = 'learner';

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Reviewer was the teacher',
            self::Learner => 'Reviewer was the learner',
        };
    }
}
