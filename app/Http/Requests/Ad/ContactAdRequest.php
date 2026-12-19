<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use Illuminate\Foundation\Http\FormRequest;

class ContactAdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('source')) {
            return;
        }

        $raw = $this->input('source');
        if (! is_string($raw)) {
            $this->merge(['source' => null]);

            return;
        }

        $trimmed = trim($raw);
        $this->merge([
            'source' => $trimmed === '' ? null : mb_substr($trimmed, 0, 30),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:whatsapp,phone,email,inquiry',
            'message' => 'required_if:type,inquiry|nullable|string|max:500',
            'wants_whatsapp_reply' => 'nullable|boolean',
            'source' => 'nullable|string|max:30',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'نوع التواصل',
            'message' => 'تفاصيل الاستفسار',
            'wants_whatsapp_reply' => 'الرد عبر واتساب',
            'source' => 'مصدر الزيارة',
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'يجب تحديد نوع التواصل',
            'type.in' => 'نوع التواصل غير صحيح',
            'message.required_if' => 'يجب كتابة تفاصيل الاستفسار',
            'message.max' => 'الاستفسار يجب ألا يتجاوز 500 حرف',
            'wants_whatsapp_reply.boolean' => 'قيمة الرد عبر واتساب غير صحيحة',
            'source.string' => 'مصدر الزيارة يجب أن يكون نصاً',
            'source.max' => 'مصدر الزيارة يجب ألا يتجاوز 30 حرفاً',
        ];
    }
}
