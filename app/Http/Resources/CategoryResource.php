<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'category',
            'attributes' => [
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description,
                'icon' => $this->icon,
                'skills_count' => $this->whenLoaded('skills', fn () => $this->skills->count()),
                'parent' => $this->when($this->relationLoaded('parent') && $this->parent, [
                    'id' => $this->parent?->id,
                    'name' => $this->parent?->name,
                    'slug' => $this->parent?->slug,
                ]),
                'children' => $this->when($this->relationLoaded('children'), fn () => 
                    $this->children->map(fn ($child) => [
                        'id' => $child->id,
                        'name' => $child->name,
                        'slug' => $child->slug,
                        'skills_count' => $child->skills->count(),
                    ])
                ),
                'skills' => $this->when($this->relationLoaded('skills'), fn () => 
                    $this->skills->map(fn ($skill) => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'slug' => $skill->slug,
                        'providers_count' => $skill->providers()->count(),
                    ])
                ),
            ],
        ];
    }
}
