<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SkillResource extends JsonResource
{
    protected ?array $stats = null;

    /**
     * Set stats for detailed skill view.
     */
    public function withStats(array $stats): self
    {
        $this->stats = $stats;
        return $this;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'type' => 'skill',
            'attributes' => [
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description,
                'icon' => $this->icon,
                'category' => $this->when($this->relationLoaded('category'), [
                    'id' => $this->category?->id,
                    'name' => $this->category?->name,
                    'slug' => $this->category?->slug,
                ]),
                'providers_count' => $this->providers()->count(),
                'seekers_count' => $this->seekers()->count(),
            ],
        ];

        if ($this->stats) {
            $data['attributes']['stats'] = $this->stats;
        }

        return $data;
    }
}
