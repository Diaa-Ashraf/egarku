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
            'reference' => ['required_if:method,vodafone_cash,instapay', 'nullable', 'string', 'max:120'],
            'proof_image' => ['required_if:method,vodafone_cash,instapay', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'يرجى اختيار وسيلة الدفع.',
            'method.in' => 'وسيلة الدفع المختارة غير مدعومة.',
            'reference.required_if' => 'يرجى إدخال رقم العملية أو الرقم المحوّل منه.',
            'reference.max' => 'رقم العملية يجب ألا يتجاوز 120 حرفاً.',
            'proof_image.required_if' => 'يرجى إرفاق صورة إيصال التحويل لتأكيد الدفع اليدوي.',
            'proof_image.image' => 'يجب أن يكون إيصال التحويل ملف صورة صالحاً.',
            'proof_image.mimes' => 'صيغة الإيصال يجب أن تكون JPG أو PNG أو WebP.',
            'proof_image.max' => 'حجم صورة الإيصال يجب ألا يتجاوز 5 ميجابايت.',
        ];
    }
}
