<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'user',
            'attributes' => [
                'email' => $this->email,
                'username' => $this->username,
                'display_name' => $this->display_name,
                'avatar_url' => $this->avatar_url,
                'bio' => $this->bio,
                'timezone' => $this->timezone,
                'locale' => $this->locale,
                'status' => $this->status->value,
                'email_verified_at' => $this->email_verified_at?->toIso8601String(),
                'reputation_score' => (float) $this->reputation_score,
                'total_sessions_taught' => $this->total_sessions_taught,
                'total_sessions_learned' => $this->total_sessions_learned,
                'created_at' => $this->created_at->toIso8601String(),
                'updated_at' => $this->updated_at->toIso8601String(),
            ],
            'relationships' => [
                'wallet' => [
                    'data' => $this->when($this->relationLoaded('wallet'), [
                        'id' => $this->wallet?->id,
                        'type' => 'wallet',
                    ]),
                ],
            ],
        ];
    }
}
