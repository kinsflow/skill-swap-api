<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TokenStatus;
use App\Enums\VerificationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationToken extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'type',
        'token_hash',
        'identifier',
        'status',
        'attempts',
        'max_attempts',
        'expires_at',
        'verified_at',
        'invalidated_at',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => VerificationType::class,
            'status' => TokenStatus::class,
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VerificationLog::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function isUsable(): bool
    {
        return $this->status === TokenStatus::Pending 
            && !$this->isExpired() 
            && !$this->isExhausted();
    }

    public function incrementAttempts(): void
    {
        $this->increment('attempts');
        
        if ($this->isExhausted()) {
            $this->update(['status' => TokenStatus::Exhausted]);
        }
    }

    public function markAsVerified(): void
    {
        $this->update([
            'status' => TokenStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    public function markAsExpired(): void
    {
        $this->update(['status' => TokenStatus::Expired]);
    }

    public function markAsInvalidated(): void
    {
        $this->update([
            'status' => TokenStatus::Invalidated,
            'invalidated_at' => now(),
        ]);
    }
}
