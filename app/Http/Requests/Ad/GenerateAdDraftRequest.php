<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use Illuminate\Foundation\Http\FormRequest;

class GenerateAdDraftRequest extends FormRequest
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
            'prompt' => ['required', 'string', 'min:8', 'max:1000'],
            'tone' => ['nullable', 'string', 'in:practical,luxury,student'],
            'marketplace_id' => ['nullable', 'integer', 'exists:marketplaces,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'يرجى كتابة وصف مختصر للوحدة لتوليد الإعلان.',
            'prompt.string' => 'النص المدخل يجب أن يكون نصاً صحيحاً.',
            'prompt.min' => 'اكتب جملة أوضح قليلاً (8 أحرف على الأقل) لكي نتمكن من صياغة الإعلان.',
            'prompt.max' => 'النص المدخل يجب ألا يتجاوز 1000 حرف.',
            'tone.string' => 'أسلوب الصياغة يجب أن يكون نصاً.',
            'tone.in' => 'الأسلوب المختار غير صالح.',
            'marketplace_id.integer' => 'معرف السوق غير صالح.',
            'marketplace_id.exists' => 'السوق المختار غير موجود.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'prompt' => 'وصف الوحدة المختصر',
            'tone' => 'أسلوب الإعلان',
            'marketplace_id' => 'السوق',
        ];
    }
}
