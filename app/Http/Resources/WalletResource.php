<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'wallet',
            'attributes' => [
                'available_balance' => (float) $this->available_balance,
                'escrowed_balance' => (float) $this->escrowed_balance,
                'total_balance' => $this->total_balance,
                'lifetime_earned' => (float) $this->lifetime_earned,
                'lifetime_spent' => (float) $this->lifetime_spent,
            ],
        ];
    }
}
