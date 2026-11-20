<?php

declare(strict_types=1);

namespace App\Http\Requests\RoomRental;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'stay_months' => ['required', 'integer', 'min:1', 'max:36'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],
            'smoker' => ['nullable', 'boolean'],
            'has_pets' => ['nullable', 'boolean'],
            'gender' => ['nullable', 'in:male,female'],
            'message' => ['nullable', 'string', 'max:1500'],
        ];
    }

    public function messages(): array
    {
        return [
            'move_in_date.required' => 'يرجى تحديد تاريخ الانتقال المتوقع.',
            'move_in_date.after_or_equal' => 'تاريخ الانتقال يجب أن يكون اليوم أو لاحقاً.',
            'stay_months.required' => 'يرجى تحديد مدة الإقامة بالأشهر.',
            'gender.in' => 'النوع يجب أن يكون male أو female.',
        ];
    }
}
