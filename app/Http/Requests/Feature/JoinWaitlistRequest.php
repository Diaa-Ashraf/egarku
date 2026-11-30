<?php

declare(strict_types=1);

namespace App\Http\Requests\Feature;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class JoinWaitlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => ValidPhoneNumber::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'feature_key' => 'required|string|exists:feature_flags,key',
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:25', new ValidPhoneNumber],
            'email' => 'nullable|email|max:150',
            'city_id' => 'nullable|exists:cities,id',
            'role_type' => 'required|in:landlord,tenant,company',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'feature_key.required' => 'يجب تحديد الميزة المطلوبة',
            'feature_key.exists' => 'الميزة المختارة غير موجودة',
            'name.required' => 'الاسم مطلوب',
            'name.max' => 'الاسم يجب ألا يتجاوز 120 حرفاً',
            'phone.required' => 'رقم الهاتف مطلوب',
            'phone.regex' => 'يرجى إدخال رقم هاتف صحيح (مثال: 01012345678)',
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 25 حرفاً',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة',
            'city_id.exists' => 'المحافظة المختارة غير موجودة',
            'role_type.required' => 'يجب تحديد صفة المستخدم',
            'role_type.in' => 'صفة المستخدم يجب أن تكون مالك أو مستأجر أو شركة',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'feature_key' => 'الميزة',
            'name' => 'الاسم',
            'phone' => 'رقم الهاتف',
            'email' => 'البريد الإلكتروني',
            'city_id' => 'المحافظة',
            'role_type' => 'صفة المستخدم',
            'notes' => 'الملاحظات',
        ];
    }
}
