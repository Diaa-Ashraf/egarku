<?php

declare(strict_types=1);

namespace App\Http\Requests\Matching;

use Illuminate\Foundation\Http\FormRequest;

class ParseMatchPromptRequest extends FormRequest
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
            'prompt' => 'required|string|min:5|max:500',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'يرجى كتابة مواصفات العقار المطلوب',
            'prompt.min' => 'وصف الطلب يجب ألا يقل عن 5 أحرف',
            'prompt.max' => 'وصف الطلب يجب ألا يتجاوز 500 حرف',
        ];
    }
}
