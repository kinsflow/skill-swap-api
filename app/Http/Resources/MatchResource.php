<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $role = $this->getRoleForUser($user);
        $otherUser = $role === 'requester' ? $this->provider : $this->requester;

        return [
            'id' => $this->id,
            'type' => 'match',
            'attributes' => [
                'skill' => $this->when($this->relationLoaded('skill'), [
                    'id' => $this->skill?->id,
                    'name' => $this->skill?->name,
                ]),
                'other_user' => $this->when($otherUser, [
                    'id' => $otherUser?->id,
                    'username' => $otherUser?->username,
                    'display_name' => $otherUser?->display_name,
                    'avatar_url' => $otherUser?->avatar_url,
                ]),
                'match_score' => (float) $this->match_score,
                'match_type' => $this->match_type->value,
                'status' => $this->status->value,
                'my_role' => $role,
                'my_action' => $role === 'requester' 
                    ? $this->requester_action?->value 
                    : $this->provider_action?->value,
                'their_action' => $role === 'requester' 
                    ? $this->provider_action?->value 
                    : $this->requester_action?->value,
                'message' => $this->message,
                'expires_at' => $this->expires_at->toIso8601String(),
                'created_at' => $this->created_at->toIso8601String(),
            ],
        ];
    }
}
