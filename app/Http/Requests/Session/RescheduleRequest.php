<?php

declare(strict_types=1);

namespace App\Http\Requests\Session;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_scheduled_start' => ['required', 'date', 'after:now', 'before:+90 days'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
