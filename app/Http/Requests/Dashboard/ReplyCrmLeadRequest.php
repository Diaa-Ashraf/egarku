<?php

declare(strict_types=1);

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class ReplyCrmLeadRequest extends FormRequest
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
            'reply' => ['required', 'string', 'min:2', 'max:1500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reply.required' => 'يرجى كتابة نص الرد للعميل.',
            'reply.string' => 'نص الرد يجب أن يكون نصاً صالحاً.',
            'reply.min' => 'نص الرد قصير جداً (حرفان على الأقل).',
            'reply.max' => 'نص الرد يجب ألا يتجاوز 1500 حرف.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reply' => 'نص الرد',
        ];
    }
}
