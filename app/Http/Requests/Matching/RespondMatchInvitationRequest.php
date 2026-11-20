<?php

declare(strict_types=1);

namespace App\Http\Requests\Matching;

use Illuminate\Foundation\Http\FormRequest;

class RespondMatchInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => 'required|in:accepted,declined',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'يجب تحديد قرارك بخصوص الدعوة',
            'status.in' => 'القرار يجب أن يكون قبولاً أو رفضاً',
        ];
    }
}
