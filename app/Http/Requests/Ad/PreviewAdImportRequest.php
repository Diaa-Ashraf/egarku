<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use Illuminate\Foundation\Http\FormRequest;

class PreviewAdImportRequest extends FormRequest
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
            'file' => ['nullable', 'file', 'mimes:csv,txt,xlsx', 'max:5120', 'required_without:raw_text'],
            'raw_text' => ['nullable', 'string', 'min:10', 'max:30000', 'required_without:file'],
            'marketplace_id' => ['nullable', 'integer', 'exists:marketplaces,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required_without' => 'يرجى رفع ملف Excel أو CSV أو لصق نصوص الإعلانات.',
            'file.file' => 'الملف المرفوع غير صالح.',
            'file.mimes' => 'صيغة الملف يجب أن تكون XLSX أو CSV فقط.',
            'file.max' => 'حجم الملف يجب ألا يتجاوز 5 ميجابايت.',
            'raw_text.required_without' => 'يرجى لصق نصوص الإعلانات أو رفع ملف Excel/CSV.',
            'raw_text.string' => 'النص المُلصق يجب أن يكون نصاً صحيحاً.',
            'raw_text.min' => 'النص المُلصق قصير جداً للمعاينة (10 أحرف على الأقل).',
            'raw_text.max' => 'النص المُلصق يجب ألا يتجاوز 30,000 حرف.',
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
            'file' => 'ملف الإعلانات',
            'raw_text' => 'نصوص الإعلانات',
            'marketplace_id' => 'السوق',
        ];
    }
}
