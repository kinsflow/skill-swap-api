<?php

declare(strict_types=1);

namespace App\Http\Requests\UserSkill;

use App\Enums\ProficiencyLevel;
use App\Enums\UserSkillType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'uuid', 'exists:skills,id'],
            'type' => ['required', Rule::enum(UserSkillType::class)],
            'proficiency_level' => ['required', Rule::enum(ProficiencyLevel::class)],
            'hourly_rate' => ['required_if:type,offer', 'nullable', 'numeric', 'min:0.50', 'max:5.00'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'years_experience' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50'],
        ];
    }
}
