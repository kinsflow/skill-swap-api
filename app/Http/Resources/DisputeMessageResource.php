<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisputeMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'dispute_message',
            'attributes' => [
                'from' => $this->from_type,
                'content' => $this->content,
                'attachments' => $this->attachments ?? [],
                'created_at' => $this->created_at->toIso8601String(),
            ],
        ];
    }
}
