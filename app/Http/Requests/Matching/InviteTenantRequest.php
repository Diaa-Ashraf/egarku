<?php

declare(strict_types=1);

namespace App\Http\Requests\Matching;

use Illuminate\Foundation\Http\FormRequest;

class InviteTenantRequest extends FormRequest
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
            'match_profile_id' => 'required|integer|exists:tenant_match_profiles,id',
            'message' => 'nullable|string|max:500',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'match_profile_id.required' => 'يجب تحديد طلب المستأجر',
            'match_profile_id.exists' => 'طلب المستأجر غير موجود',
            'message.max' => 'رسالة الدعوة يجب ألا تتجاوز 500 حرف',
        ];
    }
}
