<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class DeleteDeviceTokenRequest extends FormRequest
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'token' => 'رمز الجهاز',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'رمز الجهاز مطلوب لإيقاف الإشعارات.',
            'token.string' => 'صيغة رمز الجهاز غير صحيحة.',
            'token.min' => 'رمز الجهاز غير صالح.',
            'token.max' => 'رمز الجهاز أطول من الحد المسموح.',
        ];
    }
}
