<?php

declare(strict_types=1);

namespace App\Http\Requests\Ad;

use App\Enums\AvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAvailabilityRequest extends FormRequest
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
            'availability_status' => ['required', Rule::enum(AvailabilityStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'availability_status.required' => 'يجب تحديد حالة توفر الوحدة',
            'availability_status.enum' => 'حالة التوفر المختارة غير صالحة (متاحة، محجوزة، مؤجرة)',
        ];
    }
}
