<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'transaction',
            'attributes' => [
                'type' => $this->type->value,
                'amount' => (float) $this->amount,
                'balance_after' => (float) $this->balance_after,
                'description' => $this->description,
                'reference' => $this->when($this->reference_type, [
                    'type' => $this->reference_type ? class_basename($this->reference_type) : null,
                    'id' => $this->reference_id,
                ]),
                'metadata' => $this->metadata,
                'created_at' => $this->created_at->toIso8601String(),
            ],
        ];
    }
}
