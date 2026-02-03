<?php

declare(strict_types=1);

namespace App\Http\Requests\Match;

use Illuminate\Foundation\Http\FormRequest;

class CreateMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'uuid', 'exists:users,id'],
            'skill_id' => ['required', 'uuid', 'exists:skills,id'],
            'message' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
