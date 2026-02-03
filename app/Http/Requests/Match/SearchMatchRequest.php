<?php

declare(strict_types=1);

namespace App\Http\Requests\Match;

use App\Enums\ProficiencyLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skill_id' => ['required', 'uuid', 'exists:skills,id'],
            'type' => ['sometimes', 'in:find_teacher,find_learner'],
            'filters' => ['sometimes', 'array'],
            'filters.max_hourly_rate' => ['sometimes', 'numeric', 'min:0'],
            'filters.min_rating' => ['sometimes', 'numeric', 'min:0', 'max:5'],
            'filters.proficiency_levels' => ['sometimes', 'array'],
            'filters.proficiency_levels.*' => ['sometimes', Rule::enum(ProficiencyLevel::class)],
            'filters.timezone_preference' => ['sometimes', 'in:same,any'],
            'filters.availability_days' => ['sometimes', 'array'],
            'filters.availability_days.*' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
