<?php

declare(strict_types=1);

namespace App\Http\Requests\Dispute;

use Illuminate\Foundation\Http\FormRequest;

class AddMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:2000'],
            'attachments' => ['sometimes', 'array'],
        ];
    }
}
