<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Models\Ad;
use App\Models\AdReport;
use App\Models\AdReportNote;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\CacheVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
                'reported_user_id' => $ad->user_id,
                'reason' => $data['reason'],
                'details' => $data['details'],
                'evidence_images' => $storedEvidence !== [] ? $storedEvidence : null,
                'status' => AdReportStatus::Pending->value,
                'action_taken' => AdReportAction::None->value,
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

        Cache::forget('admin_stats');
        CacheVersion::bump('admin_notifications', 'ads', 'home', 'marketplace', 'search');

        return $report->fresh(['ad:id,title']);
    }

    public function markUnderReview(AdReport $report, ?string $note = null, ?int $adminId = null): AdReport
    {
        DB::transaction(function () use ($report, $note, $adminId): void {
            $report->update([
                'status' => AdReportStatus::UnderReview->value,
                'reviewed_by' => $adminId ?? $report->reviewed_by,
            ]);

            if ($note !== null && trim($note) !== '') {
                $this->recordTeamNote($report, trim($note), $adminId, true);
            }
        });

        return $report->fresh(['ad', 'reporter', 'reportedUser', 'notes']);
    }

    public function addTeamNote(AdReport $report, string $note, ?int $adminId = null, bool $isInternal = true): AdReportNote
    {
        return $this->recordTeamNote($report, trim($note), $adminId, $isInternal);
    }

    public function confirmViolation(
        AdReport $report,
        ?string $adminNotes = null,
        ?int $adminId = null,
        bool $rejectAd = true,
        AdReportAction|string|null $action = null,
        ?string $resolutionNote = null
    ): AdReport {
        $resolvedAction = match (true) {
            $action instanceof AdReportAction => $action,
            is_string($action) && AdReportAction::tryFrom($action) !== null => AdReportAction::from($action),
            default => $rejectAd ? AdReportAction::AdHidden : AdReportAction::WarningSent,
        };

        $shouldRejectAd = $rejectAd || in_array($resolvedAction, [AdReportAction::AdHidden, AdReportAction::UserBanned], true);
        $shouldBanUser = $resolvedAction === AdReportAction::UserBanned;
        $publicNote = $resolutionNote !== null && trim($resolutionNote) !== '' ? trim($resolutionNote) : null;

        DB::transaction(function () use ($report, $adminNotes, $adminId, $shouldRejectAd, $shouldBanUser, $resolvedAction, $publicNote): void {
            $ad = $report->ad()->withTrashed()->with('vendorProfile')->first();
            $reportedUserId = $report->reported_user_id ?: $ad?->user_id;

            $report->update([
                'reported_user_id' => $reportedUserId,
                'status' => AdReportStatus::ConfirmedViolation->value,
                'action_taken' => $resolvedAction->value,
                'admin_notes' => $adminNotes,
                'resolution_note' => $publicNote,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            $teamNoteText = $resolvedAction->label()
                .($adminNotes !== null && trim($adminNotes) !== '' ? ': '.trim($adminNotes) : '');
            $this->recordTeamNote($report, $teamNoteText, $adminId, true);

            $reason = $report->reason instanceof AdReportReason
                ? $report->reason
                : AdReportReason::from((string) $report->reason);

            if ($ad) {
                $adUpdates = ['is_flagged' => true];

                if ($shouldRejectAd) {
                    $adUpdates['status'] = 'rejected';
                    $adUpdates['rejection_reason'] = $publicNote ?? 'تم رفض الإعلان بسبب تأكيد مخالفة بناءً على بلاغات المستخدمين';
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

                $ownerBody = match (true) {
                    $shouldBanUser => 'تم إيقاف حسابك وإخفاء إعلاناتك لمخالفة سياسات المنصة.'
                        .($publicNote ? " السبب: {$publicNote}" : ''),
                    $reason === AdReportReason::BrokerPosingAsOwner => "تم تأكيد مخالفة انتحال صفة المالك على إعلانك \"{$ad->title}\" وتم سحب شارة المالك المباشر.",
                    $resolvedAction === AdReportAction::WarningSent => "تنبيه إداري بخصوص إعلانك \"{$ad->title}\": "
                        .($publicNote ?? 'يرجى مراجعة بيانات الإعلان والالتزام بشروط المنصة.'),
                    default => "تم اتخاذ إجراء إداري على إعلانك \"{$ad->title}\" بعد مراجعة البلاغات الواردة.",
                };

                if ($ad->user_id) {
                    UserNotification::send([
                        'user_id' => $ad->user_id,
                        'type' => UserNotification::TYPE_REPORT_UPDATE,
                        'title' => $shouldBanUser ? 'إيقاف الحساب وإخفاء الإعلانات' : ($resolvedAction === AdReportAction::WarningSent ? 'تحذير رسمي بشأن إعلانك' : 'تحديث بشأن مخالفة على إعلانك'),
                        'body' => $ownerBody,
                        'related_id' => $ad->id,
                        'related_type' => Ad::class,
                    ]);
                }
            }

            if ($shouldBanUser && $reportedUserId) {
                $bannedUser = User::find($reportedUserId);
                if ($bannedUser) {
                    $this->applyBanToUser(
                        $bannedUser,
                        $publicNote ?? 'حظر الحساب بناءً على تأكيد مخالفة جسيمة من بلاغات المستخدمين',
                        false
                    );
                }
            }

            UserNotification::send([
                'user_id' => $report->reporter_id,
                'type' => UserNotification::TYPE_REPORT_UPDATE,
                'title' => 'تمت مراجعة بلاغك',
                'body' => 'شكراً لمساهمتك في الحفاظ على مصداقية إيجاركو. تم التحقق من البلاغ وتطبيق قرار الإدارة: '.$resolvedAction->label().'.',
                'related_id' => $report->id,
                'related_type' => AdReport::class,
            ]);
        });

        Cache::forget('admin_stats');
        CacheVersion::bump('ads', 'home', 'marketplace', 'search', 'vendors', 'dashboard', 'admin_notifications');

        return $report->fresh(['ad', 'reporter', 'reportedUser', 'notes']);
    }

    public function dismiss(
        AdReport $report,
        ?string $adminNotes = null,
        ?int $adminId = null,
        ?string $resolutionNote = null
    ): AdReport {
        $publicNote = $resolutionNote !== null && trim($resolutionNote) !== '' ? trim($resolutionNote) : null;

        DB::transaction(function () use ($report, $adminNotes, $adminId, $publicNote): void {
            $report->update([
                'status' => AdReportStatus::Dismissed->value,
                'action_taken' => AdReportAction::None->value,
                'admin_notes' => $adminNotes,
                'resolution_note' => $publicNote,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            if ($adminNotes !== null && trim($adminNotes) !== '') {
                $this->recordTeamNote($report, 'إغلاق البلاغ (مرفوض): '.trim($adminNotes), $adminId, true);
            }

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

            UserNotification::send([
                'user_id' => $report->reporter_id,
                'type' => UserNotification::TYPE_REPORT_UPDATE,
                'title' => "تحديث على بلاغك رقم #{$report->id}",
                'body' => 'تمت مراجعة بلاغك وإغلاقه من فريق الجودة بعد الفحص.',
                'related_id' => $report->id,
                'related_type' => AdReport::class,
            ]);
        });

        Cache::forget('admin_stats');
        CacheVersion::bump('ads', 'home', 'marketplace', 'search', 'dashboard', 'admin_notifications');

        return $report->fresh(['ad', 'reporter', 'reportedUser', 'notes']);
    }

    public function listUserReports(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return AdReport::query()
            ->where('reporter_id', $userId)
            ->select([
                'id',
                'ad_id',
                'reporter_id',
                'reason',
                'details',
                'evidence_images',
                'status',
                'action_taken',
                'resolution_note',
                'reviewed_at',
                'created_at',
            ])
            ->with('ad:id,title,share_slug,status')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findUserReport(int $reportId, int $userId): AdReport
    {
        return AdReport::query()
            ->where('id', $reportId)
            ->where('reporter_id', $userId)
            ->select([
                'id',
                'ad_id',
                'reporter_id',
                'reason',
                'details',
                'evidence_images',
                'status',
                'action_taken',
                'resolution_note',
                'reviewed_at',
                'created_at',
            ])
            ->with('ad:id,title,share_slug,status')
            ->firstOrFail();
    }

    public function banUser(User $user, ?string $reason = null, ?int $adminId = null): User
    {
        $resolvedReason = $reason !== null && trim($reason) !== ''
            ? mb_substr(trim($reason), 0, 500)
            : 'حظر الحساب من إدارة المنصة لمخالفة السياسات';

        DB::transaction(function () use ($user, $resolvedReason): void {
            $this->applyBanToUser($user, $resolvedReason, true);
        });

        Log::info('User banned by admin', [
            'user_id' => $user->id,
            'admin_id' => $adminId,
            'reason' => $resolvedReason,
        ]);

        Cache::forget('admin_stats');
        CacheVersion::bump('ads', 'home', 'marketplace', 'search', 'vendors', 'dashboard', 'admin_notifications');

        return $user->refresh();
    }

    public function unbanUser(User $user, ?int $adminId = null): User
    {
        DB::transaction(static function () use ($user): void {
            $user->forceFill([
                'is_banned' => false,
                'banned_at' => null,
                'ban_reason' => null,
            ])->save();

            UserNotification::send([
                'user_id' => $user->id,
                'type' => UserNotification::TYPE_REPORT_UPDATE,
                'title' => 'تم رفع الحظر عن حسابك',
                'body' => 'تمت إعادة تفعيل حسابك على إيجاركو ويمكنك تسجيل الدخول الآن. يرجى مراجعة إعلاناتك مع الإدارة قبل إعادة النشر.',
                'related_id' => $user->id,
                'related_type' => User::class,
            ]);
        });

        Log::info('User unbanned by admin', [
            'user_id' => $user->id,
            'admin_id' => $adminId,
        ]);

        Cache::forget('admin_stats');
        CacheVersion::bump('ads', 'home', 'marketplace', 'search', 'vendors', 'dashboard', 'admin_notifications');

        return $user->refresh();
    }

    private function applyBanToUser(User $user, string $reason, bool $notifyUser): void
    {
        $safeReason = mb_substr(trim($reason), 0, 500);

        $user->forceFill([
            'is_banned' => true,
            'banned_at' => now(),
            'ban_reason' => $safeReason,
        ])->save();
        $user->tokens()->delete();

        // Hide all non-rejected ads so banned accounts cannot leave active, pending, or paused listings exposed
        Ad::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'rejected')
            ->update([
                'status' => 'rejected',
                'is_flagged' => true,
                'rejection_reason' => 'تم إيقاف حساب المعلن من الإدارة',
            ]);

        if ($notifyUser) {
            UserNotification::send([
                'user_id' => $user->id,
                'type' => UserNotification::TYPE_REPORT_UPDATE,
                'title' => 'إيقاف الحساب وإخفاء الإعلانات',
                'body' => "تم إيقاف حسابك وإخفاء إعلاناتك لمخالفة سياسات المنصة. السبب: {$safeReason}",
                'related_id' => $user->id,
                'related_type' => User::class,
            ]);
        }
    }

    private function recordTeamNote(AdReport $report, string $note, ?int $adminId, bool $isInternal): AdReportNote
    {
        return AdReportNote::create([
            'ad_report_id' => $report->id,
            'admin_user_id' => $adminId,
            'note' => $note,
            'is_internal' => $isInternal,
        ]);
    }
}
