<?php

declare(strict_types=1);

namespace App\Http\Requests\Marketing;

use App\Enums\MarketingPackageCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMarketingOrderRequest extends FormRequest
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
            'ad_id' => 'required|integer|exists:ads,id',
            'package_code' => ['required', Rule::enum(MarketingPackageCode::class)],
            'addons' => 'nullable|array',
            'addons.*' => 'string|in:photography,copywriting,social_push,matching_blast,cleaning,contract_prep,tenant_screening',
            'method' => 'required|in:paymob,fawry,vodafone_cash,instapay,cash',
            'proof_image' => [
                'nullable',
                Rule::requiredIf(function (): bool {
                    $method = (string) $this->input('method');
                    if (! in_array($method, ['vodafone_cash', 'instapay'], true)) {
                        return false;
                    }
                    $isZeroUpfront = $this->input('package_code') === MarketingPackageCode::RentIn7Days->value
                        && empty(array_filter((array) $this->input('addons', [])));

                    return ! $isZeroUpfront;
                }),
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
            ],
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ad_id.required' => 'يجب تحديد الوحدة المطلوب تسويقها',
            'ad_id.exists' => 'الوحدة المختارة غير موجودة',
            'package_code.required' => 'يجب اختيار باقة التسويق',
            'package_code.enum' => 'كود باقة التسويق غير صالح',
            'addons.array' => 'صيغة الإضافات غير صالحة',
            'addons.*.in' => 'أحد الإضافات المختارة غير مدعوم',
            'method.required' => 'يجب اختيار وسيلة الدفع',
            'method.in' => 'وسيلة الدفع المختارة غير صحيحة',
            'proof_image.required' => 'يرجى إرفاق صورة إيصال التحويل لتأكيد الطلب.',
            'proof_image.required_if' => 'يرجى إرفاق صورة إيصال التحويل لتأكيد الطلب.',
            'proof_image.image' => 'يجب أن يكون إيصال الدفع صورة صالحة.',
            'proof_image.mimes' => 'صيغة إيصال الدفع المسموحة هي: jpeg, png, jpg, webp.',
            'proof_image.max' => 'حجم صورة الإيصال يجب ألا يتجاوز 4 ميجابايت.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'proof_image' => 'صورة إيصال التحويل',
        ];
    }
}
