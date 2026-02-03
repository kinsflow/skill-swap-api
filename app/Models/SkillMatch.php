<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatchAction;
use App\Enums\MatchStatus;
use App\Enums\MatchType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkillMatch extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'matches';

    protected $fillable = [
        'requester_id',
        'provider_id',
        'skill_id',
        'match_score',
        'match_type',
        'status',
        'requester_action',
        'provider_action',
        'message',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'match_score' => 'decimal:4',
            'match_type' => MatchType::class,
            'status' => MatchStatus::class,
            'requester_action' => MatchAction::class,
            'provider_action' => MatchAction::class,
            'expires_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function isFinal(): bool
    {
        return $this->status->isFinal();
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function bothAccepted(): bool
    {
        return $this->requester_action === MatchAction::Accepted
            && $this->provider_action === MatchAction::Accepted;
    }

    public function getRoleForUser(User $user): ?string
    {
        if ($this->requester_id === $user->id) {
            return 'requester';
        }
        if ($this->provider_id === $user->id) {
            return 'provider';
        }
        return null;
    }
}
