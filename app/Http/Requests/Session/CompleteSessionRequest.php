<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use Illuminate\Foundation\Http\FormRequest;

class CompleteSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'actual_duration_minutes' => ['sometimes', 'integer', 'min:15', 'max:480'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
