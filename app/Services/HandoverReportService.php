<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use App\Models\Ad;
use App\Models\HandoverReport;
use App\Models\HandoverReportMedia;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\CacheVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class HandoverReportService
{
    public function listForUser(int $userId, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $perPage = min(30, max(1, $perPage));
        $page = max(1, $page);

        return CacheVersion::remember(
            'inspections',
            'user_list',
            ['user_id' => $userId, 'page' => $page, 'per_page' => $perPage],
            120,
            static function () use ($userId, $perPage, $page): LengthAwarePaginator {
                return HandoverReport::query()
                    ->where(static function ($q) use ($userId): void {
                        $q->where('creator_id', $userId)
                            ->orWhere('counterparty_id', $userId);
                    })
                    ->select([
                        'id',
                        'report_number',
                        'share_token',
                        'parent_report_id',
                        'ad_id',
                        'creator_id',
                        'creator_role',
                        'counterparty_id',
                        'counterparty_name',
                        'counterparty_phone',
                        'property_title',
                        'property_address',
                        'report_type',
                        'inspection_date',
                        'keys_count',
                        'status',
                        'creator_confirmed_at',
                        'counterparty_confirmed_at',
                        'verification_hash',
                        'created_at',
                    ])
                    ->with([
                        'media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
                        'creator:id,name,phone',
                        'counterparty:id,name,phone',
                        'ad:id,title,share_slug',
                    ])
                    ->orderByDesc('id')
                    ->paginate($perPage, ['*'], 'page', $page);
            }
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function createReport(int $creatorId, array $data, array $photos = [], ?UploadedFile $video = null): HandoverReport
    {
        if (! empty($data['ad_id'])) {
            $ad = Ad::query()->select(['id', 'user_id'])->findOrFail((int) $data['ad_id']);
            if ($data['creator_role'] === 'landlord' && (int) $ad->user_id !== $creatorId) {
                throw new AccessDeniedHttpException('غير مصرح بربط المحضر بإعلان لا تملكه.');
            }
        }

        if (! empty($data['parent_report_id'])) {
            $parent = HandoverReport::query()
                ->select(['id', 'creator_id', 'counterparty_id'])
                ->findOrFail((int) $data['parent_report_id']);

            if ((int) $parent->creator_id !== $creatorId && (int) $parent->counterparty_id !== $creatorId) {
                throw new AccessDeniedHttpException('غير مصرح بربط هذا المحضر بمحضر استلام سابق لا يخصك.');
            }
        }

        $counterpartyLast10 = $this->lastTenDigits((string) $data['counterparty_phone']);
        $matchedCounterparty = $counterpartyLast10 !== ''
            ? User::query()
                ->where('id', '!=', $creatorId)
                ->where('phone', 'like', "%{$counterpartyLast10}")
                ->select(['id', 'name', 'phone'])
                ->first()
            : null;

        $report = DB::transaction(function () use ($creatorId, $data, $photos, $video, $matchedCounterparty): HandoverReport {
            $report = HandoverReport::create([
                'report_number' => $this->generateUniqueReportNumber(),
                'share_token' => Str::random(40),
                'parent_report_id' => ! empty($data['parent_report_id']) ? (int) $data['parent_report_id'] : null,
                'ad_id' => ! empty($data['ad_id']) ? (int) $data['ad_id'] : null,
                'creator_id' => $creatorId,
                'creator_role' => (string) $data['creator_role'],
                'counterparty_id' => $matchedCounterparty?->id,
                'counterparty_name' => trim((string) $data['counterparty_name']),
                'counterparty_phone' => trim((string) $data['counterparty_phone']),
                'property_title' => trim((string) $data['property_title']),
                'property_address' => isset($data['property_address']) ? trim((string) $data['property_address']) : null,
                'report_type' => (string) $data['report_type'],
                'inspection_date' => ! empty($data['inspection_date']) ? $data['inspection_date'] : now()->toDateString(),
                'keys_count' => (int) ($data['keys_count'] ?? 1),
                'meter_readings' => $data['meter_readings'] ?? null,
                'room_checklist' => $data['room_checklist'] ?? [],
                'general_notes' => isset($data['general_notes']) ? trim((string) $data['general_notes']) : null,
                'status' => HandoverReportStatus::PendingCounterparty->value,
                'creator_confirmed_at' => now(),
            ]);

            foreach ($photos as $photo) {
                if (! $photo instanceof UploadedFile) {
                    continue;
                }
                $path = $photo->store("handover_reports/{$report->id}/photos", 'public');
                HandoverReportMedia::create([
                    'handover_report_id' => $report->id,
                    'media_type' => 'photo',
                    'room_label' => null,
                    'file_path' => $path,
                    'mime_type' => $photo->getClientMimeType(),
                    'file_size' => (int) $photo->getSize(),
                ]);
            }

            if ($video instanceof UploadedFile) {
                $videoPath = $video->store("handover_reports/{$report->id}/videos", 'public');
                HandoverReportMedia::create([
                    'handover_report_id' => $report->id,
                    'media_type' => 'video',
                    'room_label' => 'جولة فيديو شاملة للوحدة',
                    'file_path' => $videoPath,
                    'mime_type' => $video->getClientMimeType(),
                    'file_size' => (int) $video->getSize(),
                ]);
            }

            if ($matchedCounterparty) {
                $typeLabel = HandoverReportType::tryFrom((string) $data['report_type'])?->label() ?? 'محضر استلام';
                UserNotification::send([
                    'user_id' => $matchedCounterparty->id,
                    'type' => UserNotification::TYPE_CONTRACT_UPDATE,
                    'title' => "مطلوب اعتماد {$typeLabel} مصوّر",
                    'body' => "أنشأ الطرف الآخر المحضر رقم {$report->report_number} للوحدة \"{$report->property_title}\". يرجى المراجعة والاعتماد.",
                    'related_id' => $report->id,
                    'related_type' => HandoverReport::class,
                    'data' => [
                        'report_id' => $report->id,
                        'share_token' => $report->share_token,
                        'target_url' => "/inspections/share/{$report->share_token}",
                    ],
                ]);
            }

            return $report;
        });

        CacheVersion::bump('inspections');

        return $report->load([
            'media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
            'creator:id,name,phone',
            'counterparty:id,name,phone',
            'ad:id,title,share_slug',
        ]);
    }

    public function findByIdForUser(int $reportId, int $userId): HandoverReport
    {
        $report = HandoverReport::query()
            ->select([
                'id',
                'report_number',
                'share_token',
                'parent_report_id',
                'ad_id',
                'creator_id',
                'creator_role',
                'counterparty_id',
                'counterparty_name',
                'counterparty_phone',
                'property_title',
                'property_address',
                'report_type',
                'inspection_date',
                'keys_count',
                'meter_readings',
                'room_checklist',
                'general_notes',
                'status',
                'creator_confirmed_at',
                'counterparty_confirmed_at',
                'counterparty_notes',
                'verification_hash',
                'created_at',
            ])
            ->with([
                'media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
                'creator:id,name,phone',
                'counterparty:id,name,phone',
                'ad:id,title,share_slug',
                'parentReport:id,report_number,share_token,inspection_date,room_checklist,status',
                'parentReport.media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
            ])
            ->findOrFail($reportId);

        if ((int) $report->creator_id !== $userId && (int) $report->counterparty_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض هذا المحضر.');
        }

        return $report;
    }

    public function findByToken(string $shareToken): HandoverReport
    {
        return CacheVersion::remember(
            'inspections',
            'by_token',
            ['token' => $shareToken],
            120,
            static function () use ($shareToken): HandoverReport {
                return HandoverReport::query()
                    ->where('share_token', $shareToken)
                    ->select([
                        'id',
                        'report_number',
                        'share_token',
                        'parent_report_id',
                        'ad_id',
                        'creator_id',
                        'creator_role',
                        'counterparty_id',
                        'counterparty_name',
                        'property_title',
                        'property_address',
                        'report_type',
                        'inspection_date',
                        'keys_count',
                        'meter_readings',
                        'room_checklist',
                        'general_notes',
                        'status',
                        'creator_confirmed_at',
                        'counterparty_confirmed_at',
                        'counterparty_notes',
                        'verification_hash',
                        'created_at',
                    ])
                    ->with([
                        'media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
                        'creator:id,name',
                        'counterparty:id,name',
                        'ad:id,title,share_slug',
                        'parentReport:id,report_number,share_token,inspection_date,room_checklist,status',
                        'parentReport.media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
                    ])
                    ->firstOrFail();
            }
        );
    }

    public function confirmByToken(
        string $shareToken,
        string $decision,
        ?string $notes = null,
        ?User $actor = null,
        ?string $providedPhone = null
    ): HandoverReport {
        $updated = DB::transaction(function () use ($shareToken, $decision, $notes, $actor, $providedPhone): HandoverReport {
            $report = HandoverReport::query()
                ->with('media:id,handover_report_id,media_type,file_path')
                ->where('share_token', $shareToken)
                ->lockForUpdate()
                ->firstOrFail();

            if ($report->status === HandoverReportStatus::Locked) {
                throw new UnprocessableEntityHttpException('تم اعتماد وتجميد هذا المحضر نهائياً ولا يمكن تعديله.');
            }

            if ($actor && (int) $report->creator_id === (int) $actor->id) {
                throw new AccessDeniedHttpException('لا يمكن لمنشئ المحضر اعتماده نيابة عن الطرف الآخر.');
            }

            $expectedLast10 = $this->lastTenDigits((string) $report->counterparty_phone);
            $actorAuthorized = $actor && (
                (int) $report->counterparty_id === (int) $actor->id
                || ($expectedLast10 !== '' && $this->lastTenDigits((string) $actor->phone) === $expectedLast10)
            );
            $phoneAuthorized = $providedPhone !== null
                && $providedPhone !== ''
                && $expectedLast10 !== ''
                && $this->lastTenDigits($providedPhone) === $expectedLast10;

            if (! $actorAuthorized && ! $phoneAuthorized) {
                throw new AccessDeniedHttpException('يرجى إدخال رقم الموبايل المسجل للطرف الآخر في المحضر أو تسجيل الدخول بحسابه للتحقق.');
            }

            $now = now();
            $updates = [
                'counterparty_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $report->counterparty_notes,
            ];

            if ($actor && $report->counterparty_id === null) {
                $updates['counterparty_id'] = $actor->id;
            }

            if ($decision === 'approve') {
                $mediaPaths = $report->media->pluck('file_path')->sort()->values()->all();
                $payloadToHash = json_encode([
                    'report_number' => $report->report_number,
                    'property_title' => $report->property_title,
                    'inspection_date' => $report->inspection_date?->toDateString(),
                    'keys_count' => $report->keys_count,
                    'meter_readings' => $report->meter_readings,
                    'room_checklist' => $report->room_checklist,
                    'media_paths' => $mediaPaths,
                    'creator_confirmed_at' => $report->creator_confirmed_at?->toIso8601String(),
                    'counterparty_confirmed_at' => $now->toIso8601String(),
                ], JSON_UNESCAPED_UNICODE);

                $updates['status'] = HandoverReportStatus::Locked->value;
                $updates['counterparty_confirmed_at'] = $now;
                $updates['verification_hash'] = hash('sha256', (string) $payloadToHash);
            } else {
                $updates['status'] = HandoverReportStatus::Disputed->value;
            }

            $report->update($updates);

            $notifTitle = $decision === 'approve'
                ? 'تم اعتماد وتجميد محضر الاستلام بنجاح'
                : 'سجّل الطرف الآخر ملاحظة على محضر الاستلام';

            UserNotification::send([
                'user_id' => $report->creator_id,
                'type' => UserNotification::TYPE_CONTRACT_UPDATE,
                'title' => $notifTitle,
                'body' => "المحضر رقم {$report->report_number} ({$report->property_title}): {$report->status->label()}",
                'related_id' => $report->id,
                'related_type' => HandoverReport::class,
                'data' => [
                    'report_id' => $report->id,
                    'share_token' => $report->share_token,
                    'target_url' => "/inspections/share/{$report->share_token}",
                ],
            ]);

            return $report->fresh([
                'media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
                'creator:id,name',
                'counterparty:id,name',
                'ad:id,title,share_slug',
                'parentReport:id,report_number,share_token,inspection_date,room_checklist,status',
                'parentReport.media:id,handover_report_id,media_type,room_label,file_path,mime_type,file_size',
            ]);
        });

        CacheVersion::bump('inspections');

        return $updated;
    }

    private function generateUniqueReportNumber(): string
    {
        do {
            $candidate = 'INS-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        } while (HandoverReport::query()->where('report_number', $candidate)->exists());

        return $candidate;
    }

    private function lastTenDigits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
    }
}
