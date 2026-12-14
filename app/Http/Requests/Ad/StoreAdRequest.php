<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use App\Enums\FinishingType;
use App\Enums\GenderPreference;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'description' => 'required|string|min:30|max:5000',
            'price' => 'required|numeric|gt:0',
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
            'is_room_rental' => 'boolean',
            'room_type' => ['nullable', Rule::enum(RoomType::class)],
            'bed_count' => 'nullable|integer|min:1|max:10',
            'gender_preference' => ['nullable', Rule::enum(GenderPreference::class)],
            'utilities_included' => 'boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'address' => 'nullable|string|max:255',
            'virtual_tour_url' => 'nullable|url:https|max:500',
            'fields' => 'nullable|array',
            'fields.*' => 'string|max:500',
            'amenities' => 'nullable|array',
            'amenities.*' => 'exists:amenities,id',
            'images' => 'required|array|min:3|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $user = $this->user();
            if (! $user) {
                return;
            }

            $user->loadMissing('vendorProfile:id,user_id,work_phone,whatsapp');
            $hasPhone = ! empty($user->phone)
                || ! empty($user->vendorProfile?->work_phone)
                || ! empty($user->vendorProfile?->whatsapp);

            if (! $hasPhone) {
                $v->errors()->add('contact_phone', 'يجب إضافة رقم هاتف أو واتساب في إعدادات ملفك قبل نشر الإعلان.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'marketplace_id.required' => 'يجب اختيار السوق',
            'category_id.required' => 'يجب اختيار الكاتيجوري',
            'area_id.required' => 'يجب اختيار المنطقة',
            'title.required' => 'العنوان مطلوب',
            'description.required' => 'الوصف مطلوب',
            'description.min' => 'وصف الإعلان يجب ألا يقل عن 30 حرفاً لضمان وضوح التفاصيل',
            'description.max' => 'وصف الإعلان يجب ألا يتجاوز 5000 حرف',
            'price.required' => 'السعر مطلوب',
            'price.numeric' => 'السعر يجب أن يكون رقماً',
            'price.gt' => 'السعر يجب أن يكون أكبر من صفر',
            'weekly_price.numeric' => 'السعر الأسبوعي يجب أن يكون رقماً',
            'available_from.date' => 'تاريخ التوفر غير صالح',
            'available_to.after_or_equal' => 'تاريخ نهاية التوفر يجب أن يكون مساوياً أو بعد تاريخ البداية',
            'property_type.enum' => 'نوع العقار غير صالح',
            'finishing_type.enum' => 'نوع التشطيب غير صالح',
            'bedrooms_count.integer' => 'عدد الغرف يجب أن يكون رقماً صحيحاً',
            'bathrooms_count.integer' => 'عدد الحمامات يجب أن يكون رقماً صحيحاً',
            'area_sqm.integer' => 'المساحة يجب أن تكون رقماً صحيحاً',
            'min_rental_months.integer' => 'الحد الأدنى لمدة الإيجار يجب أن يكون رقماً صحيحاً',
            'images.required' => 'يجب إرفاق 3 صور حقيقية على الأقل للإعلان',
            'images.min' => 'يجب إرفاق 3 صور حقيقية على الأقل لضمان جودة الإعلان',
            'images.max' => 'لا يمكن إرفاق أكثر من 10 صور للإعلان',
            'images.*.image' => 'يجب أن تكون كل المرفقات صوراً صالحة',
            'images.*.mimes' => 'صيغ الصور المسموحة هي: jpeg, png, jpg, webp',
            'images.*.max' => 'الصورة يجب أن تكون أقل من 5MB',
            'is_room_rental.boolean' => 'قيمة خيار تأجير الغرفة غير صالحة',
            'room_type.enum' => 'نوع الغرفة المختار غير صالح',
            'bed_count.integer' => 'عدد الأسرة يجب أن يكون رقماً صحيحاً',
            'bed_count.min' => 'عدد الأسرة يجب أن يكون سرير واحد على الأقل',
            'bed_count.max' => 'عدد الأسرة لا يتجاوز 10 أسرة',
            'gender_preference.enum' => 'تفضيل الساكن غير صالح',
            'utilities_included.boolean' => 'قيمة شمول المرافق غير صالحة',
            'virtual_tour_url.url' => 'رابط الجولة الافتراضية يجب أن يبدأ بـ https:// ويكون صحيحاً',
            'virtual_tour_url.max' => 'رابط الجولة الافتراضية يجب ألا يتجاوز 500 حرف',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'marketplace_id' => 'السوق',
            'category_id' => 'التصنيف',
            'area_id' => 'المنطقة',
            'title' => 'عنوان الإعلان',
            'description' => 'وصف الإعلان',
            'price' => 'السعر',
            'images' => 'الصور',
            'is_room_rental' => 'نشر كإيجار بالغرفة',
            'room_type' => 'نوع الغرفة',
            'bed_count' => 'عدد الأسرة',
            'gender_preference' => 'تفضيل الساكن',
            'utilities_included' => 'شمول المرافق والإنترنت',
            'virtual_tour_url' => 'رابط الجولة الافتراضية',
        ];
    }
}
