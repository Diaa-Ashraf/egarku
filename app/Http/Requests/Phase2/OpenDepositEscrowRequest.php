<?php

declare(strict_types=1);

namespace App\Http\Requests\Phase2;

use Illuminate\Foundation\Http\FormRequest;

class OpenDepositEscrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contract_id' => ['required', 'integer', 'exists:rental_contracts,id'],
            'deposit_amount' => ['required', 'numeric', 'min:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'contract_id.required' => 'يرجى تحديد رقم العقد.',
            'deposit_amount.required' => 'يرجى إدخال مبلغ التأمين.',
        ];
    }
}
