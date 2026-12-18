<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use Illuminate\Foundation\Http\FormRequest;

class CommitAdImportRequest extends FormRequest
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
            'source_type' => ['nullable', 'string', 'in:csv,xlsx,text'],
            'original_filename' => ['nullable', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.title' => ['nullable', 'string', 'max:255'],
            'rows.*.description' => ['nullable', 'string', 'max:5000'],
            'rows.*.price' => ['nullable', 'numeric'],
            'rows.*.price_unit' => ['nullable', 'string', 'in:daily,weekly,monthly,yearly'],
            'rows.*.marketplace_id' => ['nullable', 'integer'],
            'rows.*.category_id' => ['nullable', 'integer'],
            'rows.*.city_id' => ['nullable', 'integer'],
            'rows.*.area_id' => ['nullable', 'integer'],
            'rows.*.area_name' => ['nullable', 'string', 'max:150'],
            'rows.*.city_name' => ['nullable', 'string', 'max:150'],
            'rows.*.bedrooms_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'rows.*.bathrooms_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'rows.*.area_sqm' => ['nullable', 'integer', 'min:1', 'max:50000'],
            'rows.*.finishing_type' => ['nullable', 'string', 'max:50'],
            'rows.*.is_furnished' => ['nullable', 'boolean'],
            'rows.*.is_for_students' => ['nullable', 'boolean'],
            'rows.*.is_for_expats' => ['nullable', 'boolean'],
            'rows.*.include' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'source_type.in' => 'نوع مصدر الاستيراد غير صالح.',
            'original_filename.max' => 'اسم الملف يجب ألا يتجاوز 255 حرفاً.',
            'rows.required' => 'لا توجد صفوف صالحة للاستيراد.',
            'rows.array' => 'بيانات الصفوف غير صالحة.',
            'rows.min' => 'يجب اختيار صف واحد على الأقل للاستيراد.',
            'rows.max' => 'الحد الأقصى للدفعة الواحدة هو 100 إعلان.',
            'rows.*.title.max' => 'عنوان الإعلان يجب ألا يتجاوز 255 حرفاً.',
            'rows.*.description.max' => 'وصف الإعلان يجب ألا يتجاوز 5000 حرف.',
            'rows.*.price.numeric' => 'السعر يجب أن يكون رقماً صحيحاً.',
            'rows.*.price_unit.in' => 'وحدة السعر المختارة غير صالحة.',
            'rows.*.bedrooms_count.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً.',
            'rows.*.bedrooms_count.min' => 'عدد الغرف لا يمكن أن يكون أقل من صفر.',
            'rows.*.bedrooms_count.max' => 'عدد الغرف يجب ألا يتجاوز 50.',
            'rows.*.bathrooms_count.integer' => 'عدد الحمامات يجب أن يكون رقماً صحيحاً.',
            'rows.*.bathrooms_count.min' => 'عدد الحمامات لا يمكن أن يكون أقل من صفر.',
            'rows.*.bathrooms_count.max' => 'عدد الحمامات يجب ألا يتجاوز 50.',
            'rows.*.area_sqm.integer' => 'المساحة يجب أن تكون رقماً صحيحاً.',
            'rows.*.area_sqm.min' => 'المساحة يجب أن تكون 1 متر مربع على الأقل.',
            'rows.*.area_sqm.max' => 'المساحة المدخلة تتجاوز الحد المسموح.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_type' => 'نوع المصدر',
            'original_filename' => 'اسم الملف',
            'rows' => 'صفوف الإعلانات',
            'rows.*.title' => 'عنوان الإعلان',
            'rows.*.description' => 'وصف الإعلان',
            'rows.*.price' => 'السعر',
            'rows.*.price_unit' => 'وحدة السعر',
            'rows.*.bedrooms_count' => 'عدد الغرف',
            'rows.*.bathrooms_count' => 'عدد الحمامات',
            'rows.*.area_sqm' => 'المساحة',
        ];
    }
}
