<?php

declare(strict_types=1);

namespace App\Http\Requests\Verification;

use App\Enums\VerificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVerificationRequest extends FormRequest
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
            'verification_type' => ['required', Rule::enum(VerificationType::class)],
            'ad_id' => 'nullable|integer|exists:ads,id',
            'documents' => 'required|array|min:1|max:5',
            'documents.*' => 'required|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verification_type.required' => 'يجب اختيار نوع التوثيق',
            'verification_type.enum' => 'نوع التوثيق المختار غير صالح',
            'ad_id.exists' => 'الإعلان المرتبط غير موجود',
            'documents.required' => 'يجب إرفاق مستند واحد على الأقل للتوثيق',
            'documents.array' => 'صيغة المستندات غير صالحة',
            'documents.min' => 'يجب إرفاق مستند واحد على الأقل',
            'documents.max' => 'الحد الأقصى للمستندات هو 5 ملفات',
            'documents.*.file' => 'كل مرفق يجب أن يكون ملفاً صالحاً',
            'documents.*.mimes' => 'صيغة الملف يجب أن تكون صورة (JPG, PNG, WEBP) أو PDF',
            'documents.*.max' => 'حجم الملف الواحد يجب ألا يتجاوز 5 ميجابايت',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
        ];
    }
}
