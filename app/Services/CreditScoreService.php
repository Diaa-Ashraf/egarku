<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CreditScoreEventType;
use App\Enums\CreditTier;
use App\Models\CreditScoreEvent;
use App\Models\Review;
use App\Models\User;
use App\Models\UserCreditProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CreditScoreService
{
    public const MIN_SCORE = 300;

    public const MAX_SCORE = 850;

    public const DEFAULT_SCORE = 600;

    public function getOrCreateProfile(int $userId): UserCreditProfile
    {
        return UserCreditProfile::firstOrCreate(
            ['user_id' => $userId],
            [
                'score' => self::DEFAULT_SCORE,
                'tier' => CreditTier::fromScore(self::DEFAULT_SCORE)->value,
                'fee_discount_pct' => CreditTier::fromScore(self::DEFAULT_SCORE)->feeDiscountPct(),
                'deposit_installments_eligible' => CreditTier::fromScore(self::DEFAULT_SCORE)->depositInstallmentsEligible(),
                'last_calculated_at' => now(),
            ]
        );
    }

    public function recordEvent(
        int $userId,
        CreditScoreEventType $eventType,
        ?int $delta = null,
        ?object $reference = null,
        ?string $reason = null,
        ?int $createdBy = null
    ): CreditScoreEvent {
        $appliedDelta = $delta ?? $eventType->defaultDelta();
        $eventReason = $reason ?: $eventType->label();

        $event = DB::transaction(function () use ($userId, $eventType, $appliedDelta, $reference, $eventReason, $createdBy): CreditScoreEvent {
            $profile = $this->getOrCreateProfile($userId);
            $scoreBefore = (int) $profile->score;
            $scoreAfter = max(self::MIN_SCORE, min(self::MAX_SCORE, $scoreBefore + $appliedDelta));
            $tier = CreditTier::fromScore($scoreAfter);

            $updates = [
                'score' => $scoreAfter,
                'tier' => $tier->value,
                'fee_discount_pct' => $tier->feeDiscountPct(),
                'deposit_installments_eligible' => $tier->depositInstallmentsEligible(),
                'last_calculated_at' => now(),
            ];

            match ($eventType) {
                CreditScoreEventType::OnTimePayment => $updates['on_time_payments_count'] = $profile->on_time_payments_count + 1,
                CreditScoreEventType::LatePayment, CreditScoreEventType::DefaultedPayment => $updates['late_payments_count'] = $profile->late_payments_count + 1,
                CreditScoreEventType::ContractCompleted => $updates['completed_contracts_count'] = $profile->completed_contracts_count + 1,
                CreditScoreEventType::DisputePenalty, CreditScoreEventType::FakeAdViolation => $updates['disputes_count'] = $profile->disputes_count + 1,
                default => null,
            };

            $profile->update($updates);

            return CreditScoreEvent::create([
                'user_id' => $userId,
                'event_type' => $eventType->value,
                'delta' => $scoreAfter - $scoreBefore,
                'score_before' => $scoreBefore,
                'score_after' => $scoreAfter,
                'reference_type' => $reference ? $reference::class : null,
                'reference_id' => $reference?->id,
                'reason' => $eventReason,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);
        });

        Cache::forget("credit_profile_{$userId}");

        return $event;
    }

    public function recalculateReviewMetrics(int $userId): UserCreditProfile
    {
        $stats = Review::query()
            ->where('reviewee_id', $userId)
            ->whereNotNull('published_at')
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $profile = $this->getOrCreateProfile($userId);
        $profile->update([
            'reviews_count' => (int) ($stats->total_count ?? 0),
            'average_rating' => round((float) ($stats->avg_rating ?? 0), 2),
            'last_calculated_at' => now(),
        ]);

        Cache::forget("credit_profile_{$userId}");

        return $profile->fresh();
    }

    public function getMyCreditSummary(int $userId): array
    {
        return Cache::remember("credit_profile_{$userId}", now()->addMinutes(10), function () use ($userId): array {
            $profile = $this->getOrCreateProfile($userId);
            $tier = $profile->tier instanceof CreditTier
                ? $profile->tier
                : CreditTier::from((string) $profile->tier);

            $events = CreditScoreEvent::query()
                ->where('user_id', $userId)
                ->select(['id', 'event_type', 'delta', 'score_before', 'score_after', 'reason', 'created_at'])
                ->orderByDesc('id')
                ->limit(20)
                ->get()
                ->map(static fn (CreditScoreEvent $event): array => [
                    'id' => $event->id,
                    'event_type' => $event->event_type instanceof CreditScoreEventType ? $event->event_type->value : $event->event_type,
                    'event_label' => $event->event_type instanceof CreditScoreEventType ? $event->event_type->label() : $event->reason,
                    'delta' => $event->delta,
                    'score_before' => $event->score_before,
                    'score_after' => $event->score_after,
                    'reason' => $event->reason,
                    'created_at' => $event->created_at?->toIso8601String(),
                ])
                ->all();

            return [
                'score' => (int) $profile->score,
                'min_score' => self::MIN_SCORE,
                'max_score' => self::MAX_SCORE,
                'tier' => $tier->value,
                'tier_label' => $tier->label(),
                'fee_discount_pct' => (int) $profile->fee_discount_pct,
                'deposit_installments_eligible' => (bool) $profile->deposit_installments_eligible,
                'stats' => [
                    'on_time_payments_count' => (int) $profile->on_time_payments_count,
                    'late_payments_count' => (int) $profile->late_payments_count,
                    'completed_contracts_count' => (int) $profile->completed_contracts_count,
                    'disputes_count' => (int) $profile->disputes_count,
                    'average_rating' => (float) $profile->average_rating,
                    'reviews_count' => (int) $profile->reviews_count,
                ],
                'recent_events' => $events,
            ];
        });
    }

    public function getTrustProfile(int $userId): array
    {
        $user = User::query()
            ->with('vendorProfile:id,user_id,is_verified')
            ->select(['id', 'name', 'email_verified_at', 'created_at'])
            ->findOrFail($userId);

        $summary = $this->getMyCreditSummary($userId);
        unset($summary['recent_events']);

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'is_verified' => $user->email_verified_at !== null || (bool) ($user->vendorProfile?->is_verified ?? false),
                'member_since' => $user->created_at?->toDateString(),
            ],
            'credit_profile' => $summary,
        ];
    }
}
