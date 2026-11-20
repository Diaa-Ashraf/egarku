<?php

declare(strict_types=1);

namespace App\Http\Requests\RoomRental;

use App\Enums\GenderPreference;
use App\Enums\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ad_id' => ['required', 'integer', 'exists:ads,id'],
            'room_type' => ['required', Rule::enum(RoomType::class)],
            'bed_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'bathroom_shared' => ['nullable', 'boolean'],
            'gender_preference' => ['nullable', Rule::enum(GenderPreference::class)],
            'smoking_allowed' => ['nullable', 'boolean'],
            'pets_allowed' => ['nullable', 'boolean'],
            'guests_allowed' => ['nullable', 'boolean'],
            'quiet_hours_after' => ['nullable', 'string', 'max:20'],
            'utilities_included' => ['nullable', 'boolean'],
            'included_utilities' => ['nullable', 'array'],
            'included_utilities.*' => ['string', 'max:50'],
            'monthly_rent' => ['required', 'numeric', 'min:100'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'min_stay_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'max_occupants' => ['nullable', 'integer', 'min:1', 'max:10'],
            'available_from' => ['nullable', 'date'],
            'house_rules' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ad_id.required' => 'يرجى تحديد الإعلان المرتبط بالغرفة.',
            'ad_id.exists' => 'الإعلان المحدد غير موجود.',
            'room_type.required' => 'يرجى تحديد نوع الغرفة.',
            'monthly_rent.required' => 'يرجى إدخال الإيجار الشهري للغرفة.',
            'monthly_rent.min' => 'الإيجار الشهري يجب أن يكون 100 جنيه على الأقل.',
        ];
    }
}
