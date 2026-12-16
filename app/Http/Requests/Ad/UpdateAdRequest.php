<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use App\Enums\FinishingType;
use App\Enums\GenderPreference;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:5000',
            'price' => 'sometimes|numeric|min:0',
            'weekly_price' => 'nullable|numeric|min:0',
            'price_unit' => 'nullable|in:daily,weekly,monthly,yearly',
            'area_id' => 'sometimes|exists:areas,id',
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
            'is_room_rental' => 'boolean',
            'room_type' => ['nullable', Rule::enum(RoomType::class)],
            'bed_count' => 'nullable|integer|min:1|max:10',
            'gender_preference' => ['nullable', Rule::enum(GenderPreference::class)],
            'utilities_included' => 'boolean',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'address' => 'nullable|string|max:255',
            'virtual_tour_url' => 'nullable|url:https|max:500',
            'fields' => 'nullable|array',
            'amenities' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'weekly_price.numeric' => 'السعر الأسبوعي يجب أن يكون رقماً',
            'available_from.date' => 'تاريخ التوفر غير صالح',
            'available_to.after_or_equal' => 'تاريخ نهاية التوفر يجب أن يكون مساوياً أو بعد تاريخ البداية',
            'property_type.enum' => 'نوع العقار غير صالح',
            'finishing_type.enum' => 'نوع التشطيب غير صالح',
            'bedrooms_count.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً',
            'bathrooms_count.integer' => 'عدد الحمامات يجب أن يكون رقماً صحيحاً',
            'area_sqm.integer' => 'المساحة يجب أن تكون رقماً صحيحاً',
            'min_rental_months.integer' => 'الحد الأدنى لمدة الإيجار يجب أن يكون رقماً صحيحاً',
            'virtual_tour_url.url' => 'رابط الجولة الافتراضية يجب أن يبدأ بـ https:// ويكون صحيحاً',
            'virtual_tour_url.max' => 'رابط الجولة الافتراضية يجب ألا يتجاوز 500 حرف',
            'room_type.enum' => 'نوع الغرفة غير صالح',
            'bed_count.integer' => 'عدد الأسرّة يجب أن يكون رقماً صحيحاً',
            'bed_count.min' => 'عدد الأسرّة يجب ألا يقل عن 1',
            'bed_count.max' => 'عدد الأسرّة يجب ألا يتجاوز 10',
            'gender_preference.enum' => 'تفضيل النوع غير صالح',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'عنوان الإعلان',
            'description' => 'وصف الإعلان',
            'price' => 'السعر',
            'weekly_price' => 'السعر الأسبوعي',
            'price_unit' => 'وحدة السعر',
            'area_id' => 'المنطقة',
            'bedrooms_count' => 'عدد الغرف',
            'bathrooms_count' => 'عدد الحمامات',
            'area_sqm' => 'المساحة',
            'min_rental_months' => 'الحد الأدنى لمدة الإيجار',
            'virtual_tour_url' => 'رابط الجولة الافتراضية',
        ];
    }
}
