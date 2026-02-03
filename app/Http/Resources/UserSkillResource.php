<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSkillResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'attributes' => [
                'skill' => $this->when($this->relationLoaded('skill'), [
                    'id' => $this->skill?->id,
                    'name' => $this->skill?->name,
                    'slug' => $this->skill?->slug,
                ]),
                'user' => $this->when($this->relationLoaded('user'), [
                    'id' => $this->user?->id,
                    'username' => $this->user?->username,
                    'display_name' => $this->user?->display_name,
                    'avatar_url' => $this->user?->avatar_url,
                    'reputation_score' => (float) $this->user?->reputation_score,
                ]),
                'type' => $this->type->value,
                'proficiency_level' => $this->proficiency_level->value,
                'hourly_rate' => $this->hourly_rate ? (float) $this->hourly_rate : null,
                'description' => $this->description,
                'years_experience' => $this->years_experience,
                'is_active' => $this->is_active,
                'created_at' => $this->created_at->toIso8601String(),
            ],
        ];
    }
}
