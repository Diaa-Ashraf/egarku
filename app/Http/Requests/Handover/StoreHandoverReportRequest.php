<?php

declare(strict_types=1);

namespace App\Http\Requests\Handover;

use App\Enums\HandoverReportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreHandoverReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['meter_readings', 'room_checklist'] as $jsonField) {
            $raw = $this->input($jsonField);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $updates[$jsonField] = $decoded;
                }
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ad_id' => 'nullable|integer|exists:ads,id',
            'parent_report_id' => 'nullable|integer|exists:handover_reports,id',
            'creator_role' => ['required', 'string', Rule::in(['landlord', 'tenant'])],
            'report_type' => ['required', Rule::enum(HandoverReportType::class)],
            'property_title' => 'required|string|min:4|max:200',
            'property_address' => 'nullable|string|max:255',
            'counterparty_name' => 'required|string|min:2|max:150',
            'counterparty_phone' => ['required', 'string', 'regex:/^(\+20|0020|20)?0?1[0125][0-9]{8}$/'],
            'inspection_date' => 'nullable|date',
            'keys_count' => 'nullable|integer|min:0|max:50',
            'meter_readings' => 'nullable|array',
            'meter_readings.electricity' => 'nullable|string|max:60',
            'meter_readings.water' => 'nullable|string|max:60',
            'meter_readings.gas' => 'nullable|string|max:60',
            'room_checklist' => 'nullable|array|max:20',
            'room_checklist.*.room' => 'required_with:room_checklist|string|max:80',
            'room_checklist.*.status' => 'required_with:room_checklist|string|in:good,minor_issue,needs_repair',
            'room_checklist.*.notes' => 'nullable|string|max:255',
            'general_notes' => 'nullable|string|max:2000',
            'photos' => 'nullable|array|max:15',
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'video' => 'nullable|file|mimes:mp4,webm,mov|max:30720',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $photos = $this->file('photos', []);
            $hasPhotos = is_array($photos) && count($photos) > 0;
            $hasVideo = $this->hasFile('video');

            if (! $hasPhotos && ! $hasVideo) {
                $v->errors()->add('photos', 'يجب إرفاق صورة واحدة أو فيديو واحد على الأقل لتوثيق حالة الوحدة.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ad_id.exists' => 'الإعلان المحدد غير موجود.',
            'parent_report_id.exists' => 'محضر الاستلام الأصلي المحدد غير موجود.',
            'creator_role.required' => 'يرجى تحديد صفتك في المحضر (مالك أو مستأجر).',
            'creator_role.in' => 'الصفة المختارة غير صحيحة.',
            'report_type.required' => 'يرجى تحديد نوع المحضر (استلام أو تسليم).',
            'report_type.enum' => 'نوع المحضر غير صحيح.',
            'property_title.required' => 'يرجى إدخال اسم أو عنوان الوحدة.',
            'property_title.min' => 'عنوان الوحدة يجب ألا يقل عن 4 أحرف.',
            'counterparty_name.required' => 'يرجى إدخال اسم الطرف الآخر.',
            'counterparty_phone.required' => 'يرجى إدخال رقم موبايل الطرف الآخر.',
            'counterparty_phone.regex' => 'يرجى إدخال رقم موبايل مصري صحيح للطرف الآخر (مثل 01012345678).',
            'inspection_date.date' => 'تاريخ المعاينة غير صحيح.',
            'keys_count.integer' => 'عدد المفاتيح يجب أن يكون رقماً صحيحاً.',
            'room_checklist.*.room.required_with' => 'يرجى كتابة اسم الغرفة أو البند في قائمة الفحص.',
            'room_checklist.*.status.in' => 'حالة الغرفة يجب أن تكون: سليم، ملاحظة بسيطة، أو يحتاج صيانة.',
            'general_notes.max' => 'الملاحظات العامة يجب ألا تتجاوز 2000 حرف.',
            'photos.max' => 'الحد الأقصى للصور المرفقة هو 15 صورة.',
            'photos.*.image' => 'جميع الملفات المرفقة في خانة الصور يجب أن تكون صوراً صالحة.',
            'photos.*.mimes' => 'صيغ الصور المسموحة هي: jpeg, png, jpg, webp.',
            'photos.*.max' => 'الحد الأقصى لحجم كل صورة هو 5 ميجابايت.',
            'video.mimes' => 'صيغ الفيديو المسموحة هي: mp4, webm, mov.',
            'video.max' => 'الحد الأقصى لحجم الفيديو المرفق هو 30 ميجابايت.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'creator_role' => 'صفتك',
            'report_type' => 'نوع المحضر',
            'property_title' => 'اسم الوحدة',
            'counterparty_name' => 'اسم الطرف الآخر',
            'counterparty_phone' => 'موبايل الطرف الآخر',
            'keys_count' => 'عدد المفاتيح',
            'photos' => 'الصور',
            'video' => 'الفيديو',
        ];
    }
}
