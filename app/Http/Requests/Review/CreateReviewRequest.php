<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class CreateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'communication_rating' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:5'],
            'knowledge_rating' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:5'],
            'punctuality_rating' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }
}
