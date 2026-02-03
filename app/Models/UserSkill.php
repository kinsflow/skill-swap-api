<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProficiencyLevel;
use App\Enums\UserSkillType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSkill extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'skill_id',
        'type',
        'proficiency_level',
        'hourly_rate',
        'description',
        'years_experience',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => UserSkillType::class,
            'proficiency_level' => ProficiencyLevel::class,
            'hourly_rate' => 'decimal:2',
            'years_experience' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function isOffer(): bool
    {
        return $this->type === UserSkillType::Offer;
    }

    public function isRequest(): bool
    {
        return $this->type === UserSkillType::Request;
    }
}
