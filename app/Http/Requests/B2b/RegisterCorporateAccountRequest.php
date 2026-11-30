<?php

declare(strict_types=1);

namespace App\Http\Requests\B2b;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class RegisterCorporateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('contact_phone')) {
            $this->merge(['contact_phone' => ValidPhoneNumber::normalize($this->input('contact_phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:180'],
            'commercial_register' => ['nullable', 'string', 'max:80'],
            'tax_number' => ['nullable', 'string', 'max:80'],
            'industry' => ['nullable', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30', new ValidPhoneNumber(allowLandline: true)],
            'contact_email' => ['required', 'email', 'max:160'],
            'billing_email' => ['nullable', 'email', 'max:160'],
            'billing_address' => ['nullable', 'string', 'max:255'],
            'payment_terms_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required' => 'يرجى إدخال اسم الشركة.',
            'contact_person.required' => 'يرجى إدخال اسم المسؤول عن التواصل.',
            'contact_phone.required' => 'يرجى إدخال رقم هاتف التواصل.',
            'contact_phone.regex' => 'يرجى إدخال رقم هاتف صحيح (مثال: 01012345678).',
            'contact_email.required' => 'يرجى إدخال البريد الإلكتروني للشركة.',
            'contact_email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_name' => 'اسم الشركة',
            'commercial_register' => 'السجل التجاري',
            'tax_number' => 'الرقم الضريبي',
            'industry' => 'القطاع',
            'contact_person' => 'المسؤول عن التواصل',
            'contact_phone' => 'رقم هاتف التواصل',
            'contact_email' => 'البريد الإلكتروني',
            'billing_email' => 'بريد الفوترة',
            'billing_address' => 'عنوان الفوترة',
            'payment_terms_days' => 'شروط السداد',
        ];
    }
}
