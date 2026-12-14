<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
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
            'plan_id' => ['required', 'exists:plans,id'],
            'method' => ['required', 'in:paymob,fawry,vodafone_cash,instapay,cash'],
            'reference' => ['nullable', 'required_if:method,vodafone_cash,instapay', 'string', 'min:4', 'max:100'],
            'proof_image' => ['nullable', 'required_if:method,vodafone_cash,instapay', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plan_id.required' => 'يجب اختيار الباقة.',
            'plan_id.exists' => 'الباقة المختارة غير موجودة.',
            'method.required' => 'يجب اختيار وسيلة الدفع.',
            'method.in' => 'وسيلة الدفع المختارة غير صالحة.',
            'reference.required_if' => 'يرجى إدخال رقم العملية أو الرقم المحوّل منه.',
            'reference.min' => 'رقم العملية يجب ألا يقل عن 4 أحرف/أرقام.',
            'reference.max' => 'رقم العملية يجب ألا يتجاوز 100 حرف.',
            'proof_image.required_if' => 'يرجى إرفاق صورة إيصال التحويل لتأكيد الطلب.',
            'proof_image.image' => 'يجب أن يكون إيصال الدفع صورة صالحة.',
            'proof_image.mimes' => 'صيغة إيصال الدفع المسموحة هي: jpeg, png, jpg, webp.',
            'proof_image.max' => 'حجم صورة الإيصال يجب ألا يتجاوز 4 ميجابايت.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'plan_id' => 'الباقة',
            'method' => 'وسيلة الدفع',
            'reference' => 'رقم العملية / المرجع',
            'proof_image' => 'صورة إيصال التحويل',
            'notes' => 'الملاحظات',
        ];
    }
}
