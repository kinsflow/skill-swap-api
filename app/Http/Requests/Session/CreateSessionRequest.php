<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use Illuminate\Foundation\Http\FormRequest;

class CreateSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'match_id' => ['required', 'uuid', 'exists:matches,id'],
            'scheduled_start' => ['required', 'date', 'after:now', 'before:+90 days'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Ensure duration is a multiple of 15
        if ($this->has('duration_minutes')) {
            $duration = (int) $this->duration_minutes;
            $this->merge([
                'duration_minutes' => round($duration / 15) * 15,
            ]);
        }
    }
}
