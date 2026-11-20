<?php

namespace App\Http\Requests\Ad;

use App\Enums\FinishingType;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'marketplace_id' => 'required|exists:marketplaces,id',
            'category_id' => 'required|exists:categories,id',
            'area_id' => 'required|exists:areas,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'price' => 'required|numeric|min:0',
            'weekly_price' => 'nullable|numeric|min:0',
            'price_unit' => 'nullable|in:daily,weekly,monthly,yearly',
            'is_for_expats' => 'boolean',
            'is_for_students' => 'boolean',
            'available_from' => 'nullable|date',
            'available_to' => 'nullable|date|after_or_equal:available_from',
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'bedrooms_count' => 'nullable|integer|min:0|max:50',
            'bathrooms_count' => 'nullable|integer|min:0|max:50',
            'area_sqm' => 'nullable|integer|min:1|max:50000',
            'finishing_type' => ['nullable', Rule::enum(FinishingType::class)],
            'is_furnished' => 'boolean',
            'min_rental_months' => 'nullable|integer|min:1|max:120',
            'pets_allowed' => 'boolean',
            'has_parking' => 'boolean',
            'is_b2b_ready' => 'boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'address' => 'nullable|string|max:255',
            'fields' => 'nullable|array',
            'fields.*' => 'string|max:500',
            'amenities' => 'nullable|array',
            'amenities.*' => 'exists:amenities,id',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'marketplace_id.required' => 'يجب اختيار السوق',
            'category_id.required' => 'يجب اختيار الكاتيجوري',
            'area_id.required' => 'يجب اختيار المنطقة',
            'title.required' => 'العنوان مطلوب',
            'description.required' => 'الوصف مطلوب',
            'price.required' => 'السعر مطلوب',
            'weekly_price.numeric' => 'السعر الأسبوعي يجب أن يكون رقماً',
            'available_from.date' => 'تاريخ التوفر غير صالح',
            'available_to.after_or_equal' => 'تاريخ نهاية التوفر يجب أن يكون مساوياً أو بعد تاريخ البداية',
            'property_type.enum' => 'نوع العقار غير صالح',
            'finishing_type.enum' => 'نوع التشطيب غير صالح',
            'bedrooms_count.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً',
            'bathrooms_count.integer' => 'عدد الحمامات يجب أن يكون رقماً صحيحاً',
            'area_sqm.integer' => 'المساحة يجب أن تكون رقماً صحيحاً',
            'min_rental_months.integer' => 'الحد الأدنى لمدة الإيجار يجب أن يكون رقماً صحيحاً',
            'images.*.max' => 'الصورة يجب أن تكون أقل من 5MB',
        ];
    }
}
