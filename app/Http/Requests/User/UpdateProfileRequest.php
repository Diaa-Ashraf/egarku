<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'name' => 'sometimes|string|max:100',
            'email' => 'nullable|email|unique:users,email,'.auth()->id(),
            'phone' => ['sometimes', 'string', 'max:20', new ValidPhoneNumber, 'unique:users,phone,'.auth()->id()],
            'city_id' => 'nullable|exists:cities,id',
            'account_type' => 'sometimes|string|in:individual,company',
            'marketplace_id' => 'required_if:account_type,company|exists:marketplaces,id',
            'is_expat' => 'boolean',
            'nationality' => 'nullable|string|max:3',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => 'الاسم يجب ألا يتجاوز 100 حرف.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.unique' => 'الإيميل مسجل مسبقاً.',
            'phone.unique' => 'رقم الموبايل مسجل مسبقاً.',
            'city_id.exists' => 'المحافظة المختارة غير موجودة.',
            'account_type.in' => 'نوع الحساب غير صالح.',
            'marketplace_id.required_if' => 'يرجى اختيار السوق عند التسجيل كشركة.',
            'marketplace_id.exists' => 'السوق المختار غير موجود.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الموبايل',
            'city_id' => 'المحافظة',
            'account_type' => 'نوع الحساب',
            'marketplace_id' => 'السوق',
            'is_expat' => 'حالة المغترب',
            'nationality' => 'الجنسية',
        ];
    }
}
