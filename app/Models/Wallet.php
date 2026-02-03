<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'available_balance',
        'escrowed_balance',
        'lifetime_earned',
        'lifetime_spent',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'available_balance' => 'decimal:2',
            'escrowed_balance' => 'decimal:2',
            'lifetime_earned' => 'decimal:2',
            'lifetime_spent' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function escrowsAsPayer(): HasMany
    {
        return $this->hasMany(Escrow::class, 'payer_wallet_id');
    }

    public function escrowsAsPayee(): HasMany
    {
        return $this->hasMany(Escrow::class, 'payee_wallet_id');
    }

    public function getTotalBalanceAttribute(): float
    {
        return (float) $this->available_balance + (float) $this->escrowed_balance;
    }

    public function hasAvailableBalance(float $amount): bool
    {
        return (float) $this->available_balance >= $amount;
    }
}
