<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use Illuminate\Foundation\Http\FormRequest;

class NoShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'waited_minutes' => ['required', 'integer', 'min:5', 'max:60'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
