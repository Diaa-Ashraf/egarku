<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Models\Ad;
use App\Models\AdReport;
use App\Models\Setting;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AdReportService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function submitReport(int $adId, array $data, int $reporterId): AdReport
    {
        $ad = Ad::findOrFail($adId);

        if ($ad->user_id === $reporterId) {
            throw new \Exception('لا يمكنك الإبلاغ عن إعلانك الخاص', 422);
        }

        $hasOpenReport = AdReport::query()
            ->where('ad_id', $adId)
            ->where('reporter_id', $reporterId)
            ->whereIn('status', [
                AdReportStatus::Pending->value,
                AdReportStatus::UnderReview->value,
            ])
            ->exists();

        if ($hasOpenReport) {
            throw new \Exception('لقد قمت بالإبلاغ عن هذا الإعلان مسبقاً وهو قيد المراجعة', 422);
        }

        $storedEvidence = [];
        foreach ($data['evidence_images'] ?? [] as $image) {
            if ($image instanceof UploadedFile) {
                $storedEvidence[] = $image->store("ad-reports/{$adId}", 'public');
            } elseif (is_string($image) && $image !== '') {
                $storedEvidence[] = $image;
            }
        }

        $report = DB::transaction(static function () use ($ad, $data, $reporterId, $storedEvidence): AdReport {
            $report = AdReport::create([
                'ad_id' => $ad->id,
                'reporter_id' => $reporterId,
                'reason' => $data['reason'],
                'details' => $data['details'],
                'evidence_images' => $storedEvidence !== [] ? $storedEvidence : null,
                'status' => AdReportStatus::Pending->value,
            ]);

            $uniqueOpenReports = AdReport::query()
                ->where('ad_id', $ad->id)
                ->whereIn('status', [
                    AdReportStatus::Pending->value,
                    AdReportStatus::UnderReview->value,
                ])
                ->distinct('reporter_id')
                ->count('reporter_id');

            $threshold = max(1, (int) Setting::get('ad_report_auto_flag_threshold', 3));
            $autoPause = filter_var(Setting::get('ad_report_auto_pause_enabled', true), FILTER_VALIDATE_BOOLEAN);

            if ($uniqueOpenReports >= $threshold && ! $ad->is_flagged) {
                $adUpdates = ['is_flagged' => true];
                if ($autoPause && $ad->status === 'active') {
                    $adUpdates['status'] = 'pending';
                }

                $ad->update($adUpdates);

                try {
                    NotificationService::notifyAdAutoFlagged($ad->title, $ad->id, $uniqueOpenReports);
                } catch (\Throwable) {
                    // Ignore admin notification errors
                }
            } else {
                try {
                    NotificationService::notifyNewAdReport($ad->title, $ad->id, $report->reason->label());
                } catch (\Throwable) {
                    // Ignore admin notification errors
                }
            }

            return $report;
        });

        return $report;
    }

    public function confirmViolation(
        AdReport $report,
        ?string $adminNotes = null,
        ?int $adminId = null,
        bool $rejectAd = true
    ): AdReport {
        DB::transaction(static function () use ($report, $adminNotes, $adminId, $rejectAd): void {
            $report->update([
                'status' => AdReportStatus::ConfirmedViolation->value,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            $ad = $report->ad()->with('vendorProfile')->first();
            $reason = $report->reason instanceof AdReportReason
                ? $report->reason
                : AdReportReason::from((string) $report->reason);

            if ($ad) {
                $adUpdates = ['is_flagged' => true];

                if ($rejectAd) {
                    $adUpdates['status'] = 'rejected';
                    $adUpdates['rejection_reason'] = $adminNotes ?: 'تم رفض الإعلان بسبب تأكيد مخالفة بناءً على بلاغات المستخدمين';
                }

                if ($reason === AdReportReason::BrokerPosingAsOwner) {
                    $adUpdates['ownership_verified'] = false;

                    if ($ad->vendorProfile) {
                        $newLevel = $ad->vendorProfile->is_verified
                            ? VerificationLevel::Identity->value
                            : VerificationLevel::None->value;

                        $ad->vendorProfile->update([
                            'is_direct_owner_verified' => false,
                            'owner_verified_at' => null,
                            'advertiser_role' => AdvertiserRole::Broker->value,
                            'verification_level' => $newLevel,
                        ]);
                    }
                }

                $ad->update($adUpdates);

                if ($ad->user_id) {
                    app(CreditScoreService::class)->recordEvent(
                        (int) $ad->user_id,
                        \App\Enums\CreditScoreEventType::FakeAdViolation,
                        reference: $report,
                        reason: "تأكيد مخالفة على الإعلان: {$ad->title}",
                        createdBy: $adminId
                    );
                }

                $ownerBody = $reason === AdReportReason::BrokerPosingAsOwner
                    ? "تم تأكيد مخالفة انتحال صفة المالك على إعلانك \"{$ad->title}\" وتم سحب شارة المالك المباشر."
                    : "تم اتخاذ إجراء إداري على إعلانك \"{$ad->title}\" بعد مراجعة البلاغات الواردة.";

                UserNotification::send([
                    'user_id' => $ad->user_id,
                    'type' => UserNotification::TYPE_REPORT_UPDATE,
                    'title' => 'تحديث بشأن مخالفة على إعلانك',
                    'body' => $ownerBody,
                    'related_id' => $ad->id,
                    'related_type' => Ad::class,
                ]);
            }

            UserNotification::send([
                'user_id' => $report->reporter_id,
                'type' => UserNotification::TYPE_REPORT_UPDATE,
                'title' => 'تمت مراجعة بلاغك',
                'body' => 'شكراً لمساهمتك في الحفاظ على مصداقية إيجاركو. تم التحقق من البلاغ واتخاذ اللازم.',
                'related_id' => $report->id,
                'related_type' => AdReport::class,
            ]);
        });

        return $report->fresh(['ad', 'reporter']);
    }

    public function dismiss(AdReport $report, ?string $adminNotes = null, ?int $adminId = null): AdReport
    {
        DB::transaction(static function () use ($report, $adminNotes, $adminId): void {
            $report->update([
                'status' => AdReportStatus::Dismissed->value,
                'admin_notes' => $adminNotes,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            $hasRemainingFlags = AdReport::query()
                ->where('ad_id', $report->ad_id)
                ->whereIn('status', [
                    AdReportStatus::Pending->value,
                    AdReportStatus::UnderReview->value,
                    AdReportStatus::ConfirmedViolation->value,
                ])
                ->exists();

            if (! $hasRemainingFlags) {
                Ad::where('id', $report->ad_id)->update(['is_flagged' => false]);
            }
        });

        return $report->fresh();
    }
}
