<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPublicResource extends JsonResource
{
    protected array $badges;

    public function __construct($resource, array $badges = [])
    {
        parent::__construct($resource);
        $this->badges = $badges;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'user',
            'attributes' => [
                'username' => $this->username,
                'display_name' => $this->display_name,
                'avatar_url' => $this->avatar_url,
                'bio' => $this->bio,
                'reputation_score' => (float) $this->reputation_score,
                'total_sessions_taught' => $this->total_sessions_taught,
                'total_sessions_learned' => $this->total_sessions_learned,
                'badges' => $this->badges,
                'member_since' => $this->created_at->toIso8601String(),
            ],
            'relationships' => [
                'skill_offers' => [
                    'data' => $this->whenLoaded('skillOffers', fn () => 
                        $this->skillOffers->map(fn ($skill) => [
                            'id' => $skill->id,
                            'type' => 'user_skill',
                        ])
                    ),
                ],
                'skill_requests' => [
                    'data' => $this->whenLoaded('skillRequests', fn () => 
                        $this->skillRequests->map(fn ($skill) => [
                            'id' => $skill->id,
                            'type' => 'user_skill',
                        ])
                    ),
                ],
            ],
        ];
    }
}
