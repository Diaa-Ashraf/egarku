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
            'min_rental_months' => 'nullable|integer|min:1|max:120',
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
            'city_id.integer' => 'معرف المحافظة يجب أن يكون رقماً صحيحاً',
            'city_id.exists' => 'المحافظة المختارة غير موجودة',
            'area_id.integer' => 'معرف المنطقة يجب أن يكون رقماً صحيحاً',
            'area_id.exists' => 'المنطقة المختارة غير موجودة',
            'area_ids.array' => 'المناطق المختارة يجب أن تكون قائمة صالحة',
            'area_ids.*.integer' => 'معرف المنطقة يجب أن يكون رقماً صحيحاً',
            'area_ids.*.exists' => 'إحدى المناطق المختارة غير موجودة',
            'marketplace_id.integer' => 'معرف السوق يجب أن يكون رقماً صحيحاً',
            'marketplace_id.exists' => 'السوق المختار غير موجود',
            'category_id.integer' => 'معرف التصنيف يجب أن يكون رقماً صحيحاً',
            'category_id.exists' => 'التصنيف المختار غير موجود',
            'price_min.numeric' => 'الحد الأدنى للسعر يجب أن يكون رقماً',
            'price_min.min' => 'الحد الأدنى للسعر لا يمكن أن يكون أقل من صفر',
            'price_max.numeric' => 'الحد الأقصى للسعر يجب أن يكون رقماً',
            'price_max.min' => 'الحد الأقصى للسعر لا يمكن أن يكون أقل من صفر',
            'price_unit.in' => 'وحدة السعر غير صالحة',
            'bedrooms.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً',
            'bedrooms.min' => 'عدد الغرف لا يمكن أن يكون أقل من صفر',
            'bedrooms.max' => 'عدد الغرف يجب ألا يتجاوز 50',
            'bedrooms_min.integer' => 'الحد الأدنى لعدد الغرف يجب أن يكون رقماً صحيحاً',
            'bedrooms_min.min' => 'الحد الأدنى لعدد الغرف لا يمكن أن يكون أقل من صفر',
            'bedrooms_min.max' => 'الحد الأدنى لعدد الغرف يجب ألا يتجاوز 50',
            'bedrooms_max.integer' => 'الحد الأقصى لعدد الغرف يجب أن يكون رقماً صحيحاً',
            'bedrooms_max.min' => 'الحد الأقصى لعدد الغرف لا يمكن أن يكون أقل من صفر',
            'bedrooms_max.max' => 'الحد الأقصى لعدد الغرف يجب ألا يتجاوز 50',
            'property_type.enum' => 'نوع العقار غير صالح',
            'finishing_type.enum' => 'نوع التشطيب غير صالح',
            'is_furnished.boolean' => 'حقل المفروش يجب أن يكون قيمة منطقية صحيحة',
            'move_in_date.date' => 'تاريخ السكن غير صالح',
            'rental_duration_months.integer' => 'مدة الإيجار يجب أن تكون رقماً صحيحاً',
            'rental_duration_months.min' => 'مدة الإيجار يجب ألا تقل عن شهر واحد',
            'rental_duration_months.max' => 'مدة الإيجار يجب ألا تتجاوز 120 شهراً',
            'min_rental_months.integer' => 'أقل مدة عقد يجب أن تكون رقماً صحيحاً',
            'min_rental_months.min' => 'أقل مدة عقد يجب ألا تقل عن شهر واحد',
            'min_rental_months.max' => 'أقل مدة عقد يجب ألا تتجاوز 120 شهراً',
            'pets_allowed.boolean' => 'خيار السماح بالحيوانات الأليفة غير صالح',
            'has_parking.boolean' => 'خيار موقف السيارة غير صالح',
            'direct_owner_only.boolean' => 'خيار المالك المباشر غير صالح',
            'for_expats.boolean' => 'خيار سكن المغتربين غير صالح',
            'is_for_expats.boolean' => 'خيار سكن المغتربين غير صالح',
            'for_students.boolean' => 'خيار سكن الطلبة غير صالح',
            'is_for_students.boolean' => 'خيار سكن الطلبة غير صالح',
            'b2b_ready.boolean' => 'خيار سكن الشركات غير صالح',
            'is_b2b_ready.boolean' => 'خيار سكن الشركات غير صالح',
            'verified_only.boolean' => 'خيار الإعلانات الموثقة غير صالح',
            'is_verified_listing.boolean' => 'خيار الإعلانات الموثقة غير صالح',
            'sort.in' => 'طريقة الترتيب غير صالحة',
            'page.integer' => 'رقم الصفحة يجب أن يكون رقماً صحيحاً',
            'page.min' => 'رقم الصفحة يجب أن يكون 1 على الأقل',
            'per_page.integer' => 'عدد النتائج في الصفحة يجب أن يكون رقماً صحيحاً',
            'per_page.min' => 'عدد النتائج في الصفحة يجب أن يكون 1 على الأقل',
            'per_page.max' => 'الحد الأقصى للنتائج في الصفحة هو 50',
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'كلمة البحث',
            'city_id' => 'المحافظة',
            'area_id' => 'المنطقة',
            'area_ids' => 'المناطق',
            'marketplace_id' => 'السوق',
            'category_id' => 'التصنيف',
            'price_min' => 'الحد الأدنى للسعر',
            'price_max' => 'الحد الأقصى للسعر',
            'price_unit' => 'وحدة السعر',
            'bedrooms' => 'عدد الغرف',
            'bedrooms_min' => 'الحد الأدنى لعدد الغرف',
            'bedrooms_max' => 'الحد الأقصى لعدد الغرف',
            'property_type' => 'نوع العقار',
            'finishing_type' => 'نوع التشطيب',
            'is_furnished' => 'مفروش',
            'move_in_date' => 'تاريخ السكن',
            'rental_duration_months' => 'مدة الإيجار',
            'min_rental_months' => 'أقل مدة عقد',
            'pets_allowed' => 'السماح بالحيوانات الأليفة',
            'has_parking' => 'موقف سيارة',
            'direct_owner_only' => 'مالك مباشر فقط',
            'for_expats' => 'سكن للمغتربين',
            'is_for_expats' => 'سكن للمغتربين',
            'for_students' => 'سكن للطلبة',
            'is_for_students' => 'سكن للطلبة',
            'b2b_ready' => 'جاهز للشركات',
            'is_b2b_ready' => 'جاهز للشركات',
            'verified_only' => 'إعلانات موثقة فقط',
            'is_verified_listing' => 'إعلانات موثقة فقط',
            'sort' => 'طريقة الترتيب',
            'page' => 'رقم الصفحة',
            'per_page' => 'عدد النتائج في الصفحة',
        ];
    }
}
