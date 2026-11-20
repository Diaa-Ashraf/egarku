<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreContractReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'criteria_scores' => ['nullable', 'array'],
            'criteria_scores.*' => ['integer', 'min:1', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'يرجى اختيار التقييم من 1 إلى 5.',
            'rating.min' => 'التقييم يجب أن يكون بين 1 و 5.',
            'rating.max' => 'التقييم يجب أن يكون بين 1 و 5.',
        ];
    }
}
