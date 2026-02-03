<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationEvent;
use App\Enums\VerificationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable audit log for verification events.
 * Records are never updated or deleted.
 */
class VerificationLog extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'verification_token_id',
        'event',
        'type',
        'identifier',
        'success',
        'failure_reason',
        'ip_address',
        'user_agent',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => VerificationEvent::class,
            'type' => VerificationType::class,
            'success' => 'boolean',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verificationToken(): BelongsTo
    {
        return $this->belongsTo(VerificationToken::class);
    }

    /**
     * Create a log entry - this is the primary way to create logs.
     */
    public static function record(
        User $user,
        VerificationEvent $event,
        VerificationType $type,
        string $identifier,
        bool $success,
        ?VerificationToken $token = null,
        ?string $failureReason = null,
        ?array $metadata = null
    ): self {
        return self::create([
            'user_id' => $user->id,
            'verification_token_id' => $token?->id,
            'event' => $event,
            'type' => $type,
            'identifier' => $identifier,
            'success' => $success,
            'failure_reason' => $failureReason,
            'ip_address' => request()->ip(),
            'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
