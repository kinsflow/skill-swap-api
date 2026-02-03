<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'type' => 'session',
            'attributes' => [
                'skill' => $this->when($this->relationLoaded('skill'), [
                    'id' => $this->skill?->id,
                    'name' => $this->skill?->name,
                ]),
                'teacher' => $this->when($this->relationLoaded('teacher'), [
                    'id' => $this->teacher?->id,
                    'username' => $this->teacher?->username,
                    'display_name' => $this->teacher?->display_name,
                    'avatar_url' => $this->teacher?->avatar_url,
                ]),
                'learner' => $this->when($this->relationLoaded('learner'), [
                    'id' => $this->learner?->id,
                    'username' => $this->learner?->username,
                    'display_name' => $this->learner?->display_name,
                    'avatar_url' => $this->learner?->avatar_url,
                ]),
                'match' => $this->when($this->relationLoaded('match') && $this->match, [
                    'id' => $this->match?->id,
                ]),
                'my_role' => $user ? $this->getRoleForUser($user) : null,
                'status' => $this->status->value,
                'scheduled_start' => $this->scheduled_start->toIso8601String(),
                'scheduled_end' => $this->scheduled_end->toIso8601String(),
                'actual_start' => $this->actual_start?->toIso8601String(),
                'actual_end' => $this->actual_end?->toIso8601String(),
                'duration_minutes' => $this->duration_minutes,
                'actual_duration_minutes' => $this->actual_duration_minutes,
                'hourly_rate' => (float) $this->hourly_rate,
                'total_credits' => (float) $this->total_credits,
                'meeting_url' => $this->meeting_url,
                'notes' => $this->notes,
                'cancellation_reason' => $this->cancellation_reason,
                'escrow' => $this->when($this->relationLoaded('escrow') && $this->escrow, [
                    'id' => $this->escrow?->id,
                    'status' => $this->escrow?->status->value,
                    'amount' => (float) $this->escrow?->amount,
                ]),
                'created_at' => $this->created_at->toIso8601String(),
                'updated_at' => $this->updated_at->toIso8601String(),
            ],
        ];
    }
}
