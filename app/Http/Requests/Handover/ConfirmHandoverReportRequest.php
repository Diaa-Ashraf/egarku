<?php

declare(strict_types=1);

namespace App\Http\Requests\Handover;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmHandoverReportRequest extends FormRequest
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
            'decision' => 'required|string|in:approve,dispute',
            'counterparty_phone' => ['nullable', 'string', 'regex:/^(\+20|0020|20)?0?1[0125][0-9]{8}$/'],
            'notes' => 'nullable|string|max:1000|required_if:decision,dispute',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'يرجى اختيار قرار الاعتماد أو تسجيل ملاحظة خلاف.',
            'decision.in' => 'قرار الاعتماد غير صالح.',
            'counterparty_phone.regex' => 'رقم الموبايل المدخل للتحقق غير صحيح.',
            'notes.required_if' => 'يرجى كتابة سبب الملاحظة أو الخلاف بوضوح عند الرفض أو التحفظ.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 1000 حرف.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'القرار',
            'counterparty_phone' => 'رقم الموبايل للتحقق',
            'notes' => 'الملاحظات',
        ];
    }
}
