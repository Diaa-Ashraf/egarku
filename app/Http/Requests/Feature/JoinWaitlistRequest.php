<?php

declare(strict_types=1);

namespace App\Http\Requests\Feature;

use Illuminate\Foundation\Http\FormRequest;

class JoinWaitlistRequest extends FormRequest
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
            'feature_key' => 'required|string|exists:feature_flags,key',
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:25',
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
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 25 حرفاً',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة',
            'city_id.exists' => 'المحافظة المختارة غير موجودة',
            'role_type.required' => 'يجب تحديد صفة المستخدم',
            'role_type.in' => 'صفة المستخدم يجب أن تكون مالك أو مستأجر أو شركة',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
        ];
    }
}
