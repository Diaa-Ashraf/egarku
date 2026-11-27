<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreVendorReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
            'ad_id' => ['nullable', 'integer', 'exists:ads,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'يرجى تحديد التقييم من 1 إلى 5 نجوم.',
            'rating.integer' => 'التقييم يجب أن يكون رقماً صحيحاً.',
            'rating.min' => 'التقييم يجب أن يكون نجمة واحدة على الأقل.',
            'rating.max' => 'التقييم يجب ألا يتجاوز 5 نجوم.',
            'comment.required' => 'يرجى كتابة تجربتك مع المعلن.',
            'comment.string' => 'التعليق يجب أن يكون نصاً.',
            'comment.min' => 'التعليق يجب ألا يقل عن 10 أحرف.',
            'comment.max' => 'التعليق يجب ألا يتجاوز 1000 حرف.',
            'ad_id.integer' => 'معرف الإعلان غير صالح.',
            'ad_id.exists' => 'الإعلان المحدد غير موجود.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating' => 'التقييم',
            'comment' => 'التعليق',
            'ad_id' => 'الإعلان',
        ];
    }
}
