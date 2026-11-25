<?php

declare(strict_types=1);

namespace App\Http\Requests\Dashboard;

use App\Enums\LeadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCrmLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lead_status' => ['required', Rule::enum(LeadStatus::class)],
            'vendor_notes' => ['nullable', 'string', 'max:1000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'lead_status.required' => 'يرجى تحديد مرحلة العميل',
            'Illuminate\Validation\Rules\Enum' => 'مرحلة العميل غير صالحة',
            'vendor_notes.string' => 'الملاحظات يجب أن تكون نصاً',
            'vendor_notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف',
            'next_follow_up_at.date' => 'تاريخ المتابعة القادم غير صالح',
        ];
    }

    public function attributes(): array
    {
        return [
            'lead_status' => 'مرحلة العميل',
            'vendor_notes' => 'ملاحظات المعلن',
            'next_follow_up_at' => 'موعد المتابعة القادم',
        ];
    }
}
