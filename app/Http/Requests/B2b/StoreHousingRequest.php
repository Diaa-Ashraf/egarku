<?php

declare(strict_types=1);

namespace App\Http\Requests\B2b;

use App\Enums\CorporateBillingCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHousingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'corporate_account_id' => ['required', 'integer', 'exists:corporate_accounts,id'],
            'title' => ['required', 'string', 'max:180'],
            'purpose' => ['nullable', 'string', 'in:employee_housing,project_team,executive_relocation'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'units_needed' => ['required', 'integer', 'min:1', 'max:100'],
            'occupants_count' => ['nullable', 'integer', 'min:1', 'max:500'],
            'billing_cycle' => ['required', Rule::enum(CorporateBillingCycle::class)],
            'duration_weeks' => ['nullable', 'integer', 'min:1', 'max:52'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:24'],
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'budget_per_unit' => ['nullable', 'numeric', 'min:500'],
            'furnished_required' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'corporate_account_id.required' => 'يرجى تحديد حساب الشركة.',
            'title.required' => 'يرجى إدخال عنوان طلب السكن.',
            'units_needed.required' => 'يرجى تحديد عدد الوحدات المطلوبة.',
            'billing_cycle.required' => 'يرجى تحديد دورة الفوترة.',
            'move_in_date.required' => 'يرجى تحديد تاريخ الانتقال المطلوب.',
        ];
    }
}
