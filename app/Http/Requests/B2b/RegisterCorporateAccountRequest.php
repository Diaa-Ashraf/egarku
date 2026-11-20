<?php

declare(strict_types=1);

namespace App\Http\Requests\B2b;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCorporateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:180'],
            'commercial_register' => ['nullable', 'string', 'max:80'],
            'tax_number' => ['nullable', 'string', 'max:80'],
            'industry' => ['nullable', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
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
            'contact_email.required' => 'يرجى إدخال البريد الإلكتروني للشركة.',
            'contact_email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
        ];
    }
}
