<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AdvertiserRole;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'phone' => $this->has('phone') ? ValidPhoneNumber::normalize($this->input('phone')) : null,
            'whatsapp' => $this->has('whatsapp') ? ValidPhoneNumber::normalize($this->input('whatsapp')) : null,
        ], static fn (mixed $v): bool => $v !== null));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber, 'unique:users,phone'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_expat' => ['boolean'],
            'nationality' => ['nullable', 'string', 'max:3'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'is_vendor' => ['boolean'],
            'marketplace_id' => ['required_if:is_vendor,true', 'nullable', 'exists:marketplaces,id'],
            'vendor_type' => ['required_if:is_vendor,true', 'nullable', Rule::in(['individual', 'company'])],
            'advertiser_role' => ['required_if:is_vendor,true', 'nullable', Rule::enum(AdvertiserRole::class)],
            'display_name' => ['required_if:is_vendor,true', 'nullable', 'string', 'max:100'],
            'whatsapp' => ['nullable', 'string', 'max:20', new ValidPhoneNumber],
            'company_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'حقل :attribute مطلوب',
            'string' => 'حقل :attribute يجب أن يكون نصاً',
            'email' => 'يرجى إدخال بريد إلكتروني صحيح',
            'boolean' => 'قيمة :attribute غير صالحة',
            'max' => 'حقل :attribute يجب ألا يتجاوز :max حرفاً',
            'min' => 'حقل :attribute يجب ألا يقل عن :min أحرف',
            'confirmed' => 'تأكيد :attribute غير متطابق',
            'exists' => 'القيمة المختارة في :attribute غير موجودة',
            'in' => 'القيمة المختارة في :attribute غير صالحة',
            'Illuminate\Validation\Rules\Enum' => 'صفة المعلن المختارة غير صالحة',
            'name.required' => 'الاسم مطلوب',
            'phone.required' => 'رقم الموبايل مطلوب',
            'phone.regex' => 'يرجى إدخال رقم هاتف صحيح (مثال: 01012345678)',
            'whatsapp.regex' => 'يرجى إدخال رقم واتساب صحيح (مثال: 01012345678)',
            'phone.unique' => 'رقم الموبايل مسجل مسبقاً',
            'email.unique' => 'الإيميل مسجل مسبقاً',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور 8 أحرف على الأقل',
            'password.confirmed' => 'كلمة المرور غير متطابقة',
            'marketplace_id.required_if' => 'يجب اختيار السوق',
            'vendor_type.required_if' => 'يجب اختيار نوع المعلن',
            'advertiser_role.required_if' => 'يجب اختيار صفة المعلن',
            'city_id.exists' => 'المدينة المختارة غير صالحة',
            'display_name.required_if' => 'الاسم التجاري مطلوب',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'phone' => 'رقم الموبايل',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'is_expat' => 'حالة المغترب',
            'nationality' => 'الجنسية',
            'city_id' => 'المدينة',
            'is_vendor' => 'نوع الحساب',
            'marketplace_id' => 'السوق',
            'vendor_type' => 'نوع الكيان',
            'advertiser_role' => 'صفة المعلن',
            'display_name' => 'الاسم التجاري',
            'whatsapp' => 'رقم الواتساب',
            'company_name' => 'اسم الشركة',
        ];
    }
}
