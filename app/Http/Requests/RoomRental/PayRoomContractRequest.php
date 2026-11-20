<?php

declare(strict_types=1);

namespace App\Http\Requests\RoomRental;

use Illuminate\Foundation\Http\FormRequest;

class PayRoomContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', 'string', 'in:fawry,paymob,instapay,vodafone_cash,card,wallet'],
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
