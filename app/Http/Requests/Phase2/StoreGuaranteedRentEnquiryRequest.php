<?php

declare(strict_types=1);

namespace App\Http\Requests\Phase2;

use Illuminate\Foundation\Http\FormRequest;

class StoreGuaranteedRentEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ad_id' => ['nullable', 'integer', 'exists:ads,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'property_address' => ['required', 'string', 'max:255'],
            'expected_market_rent' => ['required', 'numeric', 'min:500'],
            'contract_months' => ['nullable', 'integer', 'min:6', 'max:36'],
        ];
    }

    public function messages(): array
    {
        return [
            'property_address.required' => 'يرجى إدخال عنوان الوحدة.',
            'expected_market_rent.required' => 'يرجى إدخال القيمة الإيجارية المتوقعة.',
        ];
    }
}
