<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FinishingType;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => 'nullable|string|min:2|max:100',
            'city_id' => 'nullable|integer|exists:cities,id',
            'area_id' => 'nullable|integer|exists:areas,id',
            'area_ids' => 'nullable|array',
            'area_ids.*' => 'integer|exists:areas,id',
            'marketplace_id' => 'nullable|integer|exists:marketplaces,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'price_min' => 'nullable|numeric|min:0',
            'price_max' => 'nullable|numeric|min:0',
            'price_unit' => 'nullable|in:daily,weekly,monthly,yearly',
            'bedrooms' => 'nullable|integer|min:0|max:50',
            'bedrooms_min' => 'nullable|integer|min:0|max:50',
            'bedrooms_max' => 'nullable|integer|min:0|max:50',
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'finishing_type' => ['nullable', Rule::enum(FinishingType::class)],
            'is_furnished' => 'nullable|boolean',
            'move_in_date' => 'nullable|date',
            'rental_duration_months' => 'nullable|integer|min:1|max:120',
            'pets_allowed' => 'nullable|boolean',
            'has_parking' => 'nullable|boolean',
            'direct_owner_only' => 'nullable|boolean',
            'for_expats' => 'nullable|boolean',
            'is_for_expats' => 'nullable|boolean',
            'for_students' => 'nullable|boolean',
            'is_for_students' => 'nullable|boolean',
            'b2b_ready' => 'nullable|boolean',
            'is_b2b_ready' => 'nullable|boolean',
            'verified_only' => 'nullable|boolean',
            'is_verified_listing' => 'nullable|boolean',
            'sort' => 'nullable|in:latest,price_asc,price_desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'كلمة البحث يجب أن تكون نصاً',
            'q.min' => 'كلمة البحث يجب ألا تقل عن حرفين',
            'q.max' => 'كلمة البحث يجب ألا تتجاوز 100 حرف',
            'city_id.exists' => 'المحافظة المختارة غير موجودة',
            'area_id.exists' => 'المنطقة المختارة غير موجودة',
            'area_ids.*.exists' => 'إحدى المناطق المختارة غير موجودة',
            'marketplace_id.exists' => 'السوق المختار غير موجود',
            'category_id.exists' => 'التصنيف المختار غير موجود',
            'price_min.numeric' => 'الحد الأدنى للسعر يجب أن يكون رقماً',
            'price_max.numeric' => 'الحد الأقصى للسعر يجب أن يكون رقماً',
            'price_unit.in' => 'وحدة السعر غير صالحة',
            'property_type.enum' => 'نوع العقار غير صالح',
            'finishing_type.enum' => 'نوع التشطيب غير صالح',
            'move_in_date.date' => 'تاريخ السكن غير صالح',
            'rental_duration_months.integer' => 'مدة الإيجار يجب أن تكون رقماً صحيحاً',
            'sort.in' => 'طريقة الترتيب غير صالحة',
            'page.integer' => 'رقم الصفحة يجب أن يكون رقماً صحيحاً',
            'page.min' => 'رقم الصفحة يجب أن يكون 1 على الأقل',
            'per_page.max' => 'الحد الأقصى للنتائج في الصفحة هو 50',
        ];
    }
}
