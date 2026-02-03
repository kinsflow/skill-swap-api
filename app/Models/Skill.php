<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skill extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'icon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function providers(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'offer')->where('is_active', true);
    }

    public function seekers(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'request')->where('is_active', true);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(SkillMatch::class);
    }

    public function getProvidersCountAttribute(): int
    {
        return $this->providers()->count();
    }

    public function getSeekersCountAttribute(): int
    {
        return $this->seekers()->count();
    }
}
