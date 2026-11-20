<?php

declare(strict_types=1);

namespace App\Http\Requests\Matching;

use App\Enums\FinishingType;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMatchProfileRequest extends FormRequest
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
            'title' => 'nullable|string|max:150',
            'marketplace_id' => 'nullable|integer|exists:marketplaces,id',
            'city_id' => 'nullable|integer|exists:cities,id',
            'preferred_area_ids' => 'nullable|array',
            'preferred_area_ids.*' => 'integer|exists:areas,id',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'price_unit' => 'nullable|in:daily,weekly,monthly,yearly',
            'bedrooms_min' => 'nullable|integer|min:0|max:50',
            'bedrooms_max' => 'nullable|integer|min:0|max:50',
            'property_types' => 'nullable|array',
            'property_types.*' => [Rule::enum(PropertyType::class)],
            'finishing_types' => 'nullable|array',
            'finishing_types.*' => [Rule::enum(FinishingType::class)],
            'is_furnished' => 'nullable|boolean',
            'move_in_date' => 'nullable|date',
            'rental_duration_months' => 'nullable|integer|min:1|max:120',
            'pets_required' => 'nullable|boolean',
            'parking_required' => 'nullable|boolean',
            'direct_owner_only' => 'nullable|boolean',
            'is_for_students' => 'nullable|boolean',
            'is_for_expats' => 'nullable|boolean',
            'min_match_score' => 'nullable|integer|min:30|max:100',
            'notify_instant' => 'nullable|boolean',
            'notify_channels' => 'nullable|array',
            'notify_channels.*' => 'in:in_app,email,push',
            'is_active' => 'nullable|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'عنوان طلب البحث يجب ألا يتجاوز 150 حرفاً',
            'marketplace_id.exists' => 'السوق المختار غير موجود',
            'city_id.exists' => 'المحافظة المختارة غير موجودة',
            'preferred_area_ids.*.exists' => 'إحدى المناطق المختارة غير موجودة',
            'budget_min.numeric' => 'الحد الأدنى للميزانية يجب أن يكون رقماً',
            'budget_max.numeric' => 'الحد الأقصى للميزانية يجب أن يكون رقماً',
            'price_unit.in' => 'وحدة السعر غير صالحة',
            'property_types.*.enum' => 'أحد أنواع العقارات المختارة غير صالح',
            'finishing_types.*.enum' => 'أحد مستويات التشطيب المختارة غير صالح',
            'move_in_date.date' => 'تاريخ السكن المطلوب غير صالح',
            'rental_duration_months.integer' => 'مدة الإيجار يجب أن تكون رقماً صحيحاً',
            'min_match_score.min' => 'الحد الأدنى لنسبة التطابق يجب أن يكون 30% على الأقل',
            'min_match_score.max' => 'الحد الأقصى لنسبة التطابق هو 100%',
            'notify_channels.*.in' => 'قناة التنبيه المختارة غير مدعومة',
        ];
    }
}
