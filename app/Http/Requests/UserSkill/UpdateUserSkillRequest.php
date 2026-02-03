<?php

declare(strict_types=1);

namespace App\Http\Requests\UserSkill;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hourly_rate' => ['sometimes', 'nullable', 'numeric', 'min:0.50', 'max:5.00'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'years_experience' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
