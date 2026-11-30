<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FeaturedAdsRequest extends FormRequest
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
            'marketplace_id' => ['nullable', 'integer', 'exists:marketplaces,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,most_viewed'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'marketplace_id.integer' => 'معرف السوق يجب أن يكون رقماً صحيحاً.',
            'marketplace_id.exists' => 'السوق المختار غير موجود.',
            'city_id.integer' => 'معرف المحافظة يجب أن يكون رقماً صحيحاً.',
            'city_id.exists' => 'المحافظة المختارة غير موجودة.',
            'sort.in' => 'طريقة الترتيب المختارة غير صالحة.',
            'page.integer' => 'رقم الصفحة يجب أن يكون رقماً صحيحاً.',
            'page.min' => 'رقم الصفحة يجب أن يكون 1 على الأقل.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'marketplace_id' => 'السوق',
            'city_id' => 'المحافظة',
            'sort' => 'الترتيب',
            'page' => 'الصفحة',
        ];
    }
}
