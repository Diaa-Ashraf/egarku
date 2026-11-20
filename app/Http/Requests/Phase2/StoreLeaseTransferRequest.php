<?php

declare(strict_types=1);

namespace App\Http\Requests\Phase2;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeaseTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ad_id' => ['nullable', 'integer', 'exists:ads,id'],
            'original_contract_id' => ['nullable', 'integer', 'exists:rental_contracts,id'],
            'title' => ['required', 'string', 'max:180'],
            'monthly_rent' => ['required', 'numeric', 'min:500'],
            'remaining_months' => ['required', 'integer', 'min:1', 'max:36'],
            'deposit_to_transfer' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'يرجى إدخال عنوان عرض نقل العقد.',
            'monthly_rent.required' => 'يرجى إدخال الإيجار الشهري.',
            'remaining_months.required' => 'يرجى تحديد عدد الأشهر المتبقية في العقد.',
        ];
    }
}
