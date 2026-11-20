<?php

declare(strict_types=1);

namespace App\Http\Requests\B2b;

use Illuminate\Foundation\Http\FormRequest;

class PayCorporateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', 'in:fawry,paymob,instapay,vodafone_cash,card,wallet,bank_transfer'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'يرجى اختيار وسيلة الدفع.',
            'method.in' => 'وسيلة الدفع المختارة غير مدعومة.',
        ];
    }
}
