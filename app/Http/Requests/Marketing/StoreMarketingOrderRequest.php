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
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
        ];
    }
}
