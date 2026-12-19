<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'min:20', 'max:512'],
            'platform' => ['nullable', 'string', Rule::in(['web', 'android', 'ios'])],
            'device_label' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'token' => 'رمز الجهاز',
            'platform' => 'المنصة',
            'device_label' => 'اسم الجهاز',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'رمز الجهاز مطلوب لتفعيل الإشعارات.',
            'token.string' => 'صيغة رمز الجهاز غير صحيحة.',
            'token.min' => 'رمز الجهاز قصير جداً وغير صالح.',
            'token.max' => 'رمز الجهاز أطول من الحد المسموح.',
            'platform.in' => 'نوع المنصة يجب أن يكون web أو android أو ios.',
            'device_label.max' => 'اسم الجهاز يجب ألا يتجاوز 120 حرفاً.',
        ];
    }
}
