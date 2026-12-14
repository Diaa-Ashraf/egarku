<?php

declare(strict_types=1);

namespace App\Http\Requests\OldRent;

use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstimateOldRentRequest extends FormRequest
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
            'city_id' => 'nullable|integer|exists:cities,id',
            'area_id' => 'nullable|integer|exists:areas,id',
            'bedrooms_count' => 'nullable|integer|min:0|max:20',
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'is_furnished' => 'nullable|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'city_id.integer' => 'معرف المحافظة غير صحيح.',
            'city_id.exists' => 'المحافظة المختارة غير موجودة.',
            'area_id.integer' => 'معرف المنطقة غير صحيح.',
            'area_id.exists' => 'المنطقة المختارة غير موجودة.',
            'bedrooms_count.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً.',
            'bedrooms_count.min' => 'عدد الغرف لا يمكن أن يكون أقل من 0.',
            'bedrooms_count.max' => 'الحد الأقصى لعدد الغرف هو 20.',
            'property_type.enum' => 'نوع العقار المختار غير مدعوم.',
            'is_furnished.boolean' => 'حالة الفرش يجب أن تكون نعم أو لا.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'city_id' => 'المحافظة',
            'area_id' => 'المنطقة',
            'bedrooms_count' => 'عدد الغرف',
            'property_type' => 'نوع العقار',
            'is_furnished' => 'حالة الفرش',
        ];
    }
}
