<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewerRole;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'session_id',
        'reviewer_id',
        'reviewee_id',
        'role',
        'rating',
        'communication_rating',
        'knowledge_rating',
        'punctuality_rating',
        'comment',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'role' => ReviewerRole::class,
            'rating' => 'integer',
            'communication_rating' => 'integer',
            'knowledge_rating' => 'integer',
            'punctuality_rating' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }
}
