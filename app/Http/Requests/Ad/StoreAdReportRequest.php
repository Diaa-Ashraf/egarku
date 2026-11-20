<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use App\Enums\AdReportReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdReportRequest extends FormRequest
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
            'reason' => ['required', Rule::enum(AdReportReason::class)],
            'details' => 'required|string|min:10|max:2000',
            'evidence_images' => 'nullable|array|max:5',
            'evidence_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'يجب تحديد سبب البلاغ',
            'reason.enum' => 'سبب البلاغ المختار غير صالح',
            'details.required' => 'تفاصيل البلاغ مطلوبة',
            'details.min' => 'يرجى كتابة تفاصيل أوضح للبلاغ (10 أحرف على الأقل)',
            'details.max' => 'تفاصيل البلاغ يجب ألا تتجاوز 2000 حرف',
            'evidence_images.max' => 'الحد الأقصى لصور الإثبات هو 5 صور',
            'evidence_images.*.image' => 'ملف الإثبات يجب أن يكون صورة صالحة',
            'evidence_images.*.mimes' => 'صيغة الصورة يجب أن تكون JPG أو PNG أو WEBP',
            'evidence_images.*.max' => 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت',
        ];
    }
}
