<?php

declare(strict_types=1);

namespace App\Http\Requests\Phase2;

use Illuminate\Foundation\Http\FormRequest;

class StoreManagedPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ad_id' => ['nullable', 'integer', 'exists:ads,id'],
            'property_title' => ['required', 'string', 'max:180'],
            'nightly_rate' => ['nullable', 'numeric', 'min:100'],
            'monthly_target_revenue' => ['nullable', 'numeric', 'min:1000'],
            'commission_pct' => ['nullable', 'numeric', 'min:10', 'max:35'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_title.required' => 'يرجى إدخال اسم أو وصف الوحدة المفروشة.',
        ];
    }
}
