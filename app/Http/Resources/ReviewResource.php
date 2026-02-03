<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'review',
            'attributes' => [
                'session_id' => $this->session_id,
                'reviewer' => $this->when($this->relationLoaded('reviewer'), [
                    'username' => $this->reviewer?->username,
                    'display_name' => $this->reviewer?->display_name,
                    'avatar_url' => $this->reviewer?->avatar_url,
                ]),
                'role' => $this->role->value,
                'rating' => $this->rating,
                'communication_rating' => $this->communication_rating,
                'knowledge_rating' => $this->knowledge_rating,
                'punctuality_rating' => $this->punctuality_rating,
                'comment' => $this->comment,
                'skill_name' => $this->when(
                    $this->relationLoaded('session') && $this->session?->relationLoaded('skill'),
                    fn () => $this->session?->skill?->name
                ),
                'is_public' => $this->is_public,
                'created_at' => $this->created_at->toIso8601String(),
            ],
        ];
    }
}
