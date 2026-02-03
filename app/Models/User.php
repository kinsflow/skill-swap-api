<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserStatus;
use App\Enums\VerificationLevel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'email',
        'username',
        'password',
        'display_name',
        'avatar_url',
        'bio',
        'timezone',
        'locale',
        'status',
        'email_verified_at',
        'verification_level',
        'reputation_score',
        'total_sessions_taught',
        'total_sessions_learned',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'verification_level' => VerificationLevel::class,
            'reputation_score' => 'decimal:2',
            'total_sessions_taught' => 'integer',
            'total_sessions_learned' => 'integer',
        ];
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'email' => $this->email,
            'username' => $this->username,
            'status' => $this->status->value,
            'verification_level' => $this->verification_level?->value ?? VerificationLevel::Unverified->value,
            'email_verified' => $this->isEmailVerified(),
            'phone_verified' => false, // Phone verification not yet implemented
            'type' => 'access',
        ];
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function skillOffers(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'offer');
    }

    public function skillRequests(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'request');
    }

    public function availability(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    public function sessionsAsTeacher(): HasMany
    {
        return $this->hasMany(Session::class, 'teacher_id');
    }

    public function sessionsAsLearner(): HasMany
    {
        return $this->hasMany(Session::class, 'learner_id');
    }

    public function matchesAsRequester(): HasMany
    {
        return $this->hasMany(SkillMatch::class, 'requester_id');
    }

    public function matchesAsProvider(): HasMany
    {
        return $this->hasMany(SkillMatch::class, 'provider_id');
    }

    public function reviewsGiven(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function disputesInitiated(): HasMany
    {
        return $this->hasMany(Dispute::class, 'initiated_by');
    }

    public function verificationTokens(): HasMany
    {
        return $this->hasMany(VerificationToken::class);
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }
}
