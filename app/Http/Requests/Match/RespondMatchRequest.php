<?php

declare(strict_types=1);

namespace App\Http\Requests\Match;

use Illuminate\Foundation\Http\FormRequest;

class RespondMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:accept,decline,accepted,declined'],
            'message' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
