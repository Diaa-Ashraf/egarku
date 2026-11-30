<?php

declare(strict_types=1);

namespace App\Http\Requests\Vendor;

use App\Enums\AdvertiserRole;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'work_phone' => $this->has('work_phone') ? ValidPhoneNumber::normalize($this->input('work_phone')) : null,
            'whatsapp' => $this->has('whatsapp') ? ValidPhoneNumber::normalize($this->input('whatsapp')) : null,
        ], static fn (mixed $v): bool => $v !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'display_name' => 'sometimes|string|max:100',
            'company_name' => 'nullable|string|max:100',
            'advertiser_role' => ['sometimes', Rule::enum(AdvertiserRole::class)],
            'work_phone' => ['nullable', 'string', 'max:20', new ValidPhoneNumber(allowLandline: true)],
            'whatsapp' => ['nullable', 'string', 'max:20', new ValidPhoneNumber],
            'bio' => 'nullable|string|max:1000',
            'website' => 'nullable|url',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'display_name.max' => 'الاسم التجاري يجب ألا يتجاوز 100 حرف.',
            'company_name.max' => 'اسم الشركة يجب ألا يتجاوز 100 حرف.',
            'advertiser_role.enum' => 'صفة المعلن المختارة غير صالحة.',
            'bio.max' => 'النبذة التعريفية يجب ألا تتجاوز 1000 حرف.',
            'website.url' => 'رابط الموقع الإلكتروني غير صحيح.',
            'logo.image' => 'يرجى رفع صورة صالحة للشعار.',
            'logo.mimes' => 'صيغة الشعار يجب أن تكون jpeg أو png أو jpg أو webp.',
            'logo.max' => 'اللوجو يجب أن يكون أقل من 2MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'display_name' => 'الاسم التجاري',
            'company_name' => 'اسم الشركة',
            'advertiser_role' => 'صفة المعلن',
            'work_phone' => 'هاتف العمل',
            'whatsapp' => 'رقم الواتساب',
            'bio' => 'النبذة التعريفية',
            'website' => 'الموقع الإلكتروني',
            'logo' => 'الشعار',
        ];
    }
}
