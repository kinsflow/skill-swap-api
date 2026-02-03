<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isInitiator = $this->initiated_by === $user?->id;

        return [
            'id' => $this->id,
            'type' => 'dispute',
            'attributes' => [
                'session' => $this->when($this->relationLoaded('session'), [
                    'id' => $this->session?->id,
                    'skill_name' => $this->session?->skill?->name,
                    'scheduled_start' => $this->session?->scheduled_start?->toIso8601String(),
                ]),
                'initiated_by' => $this->when($this->relationLoaded('initiator'), [
                    'username' => $this->initiator?->username,
                    'display_name' => $this->initiator?->display_name,
                ]),
                'other_party' => $this->when($this->relationLoaded('session'), function () use ($isInitiator) {
                    $otherUser = $isInitiator
                        ? ($this->session?->teacher_id === $this->initiated_by 
                            ? $this->session?->learner 
                            : $this->session?->teacher)
                        : $this->initiator;
                    return [
                        'username' => $otherUser?->username,
                        'display_name' => $otherUser?->display_name,
                    ];
                }),
                'reason' => $this->reason->value,
                'description' => $this->description,
                'status' => $this->status->value,
                'resolution' => $this->resolution?->value,
                'resolution_notes' => $this->resolution_notes,
                'my_role' => $isInitiator ? 'initiator' : 'respondent',
                'messages' => $this->when($this->relationLoaded('messages'), fn () => 
                    DisputeMessageResource::collection($this->messages)
                ),
                'resolved_at' => $this->resolved_at?->toIso8601String(),
                'created_at' => $this->created_at->toIso8601String(),
                'updated_at' => $this->updated_at->toIso8601String(),
            ],
        ];
    }
}
