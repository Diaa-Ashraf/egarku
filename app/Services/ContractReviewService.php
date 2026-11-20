<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\CreditScoreEventType;
use App\Enums\ReviewDirection;
use App\Models\RentalContract;
use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ContractReviewService
{
    public function __construct(
        private readonly CreditScoreService $creditScoreService,
    ) {}

    public function submitContractReview(int $reviewerId, int $contractId, array $data): Review
    {
        return DB::transaction(function () use ($reviewerId, $contractId, $data): Review {
            $contract = RentalContract::query()->with('landlord.vendorProfile')->findOrFail($contractId);

            if ((int) $contract->landlord_id !== $reviewerId && (int) $contract->tenant_id !== $reviewerId) {
                throw new AccessDeniedHttpException('غير مصرح لك بتقييم هذا العقد.');
            }

            if (! in_array($contract->status, [ContractStatus::Active, ContractStatus::Completed], true)) {
                throw new UnprocessableEntityHttpException('لا يمكن تقييم العقد قبل تفعيله أو إتمامه.');
            }

            $isTenant = (int) $contract->tenant_id === $reviewerId;
            $direction = $isTenant ? ReviewDirection::TenantToLandlord : ReviewDirection::LandlordToTenant;
            $revieweeId = $isTenant ? (int) $contract->landlord_id : (int) $contract->tenant_id;

            $alreadySubmitted = Review::query()
                ->where('contract_id', $contract->id)
                ->where('reviewer_id', $reviewerId)
                ->where('review_direction', $direction->value)
                ->exists();

            if ($alreadySubmitted) {
                throw new UnprocessableEntityHttpException('لقد قمت بتقييم هذا العقد مسبقاً.');
            }

            $counterDirection = $isTenant ? ReviewDirection::LandlordToTenant : ReviewDirection::TenantToLandlord;
            $counterReview = Review::query()
                ->where('contract_id', $contract->id)
                ->where('review_direction', $counterDirection->value)
                ->first();

            $now = now();
            $shouldPublishBoth = $counterReview !== null;

            $review = Review::create([
                'reviewer_id' => $reviewerId,
                'vendor_profile_id' => $isTenant ? $contract->landlord?->vendorProfile?->id : null,
                'ad_id' => $contract->ad_id,
                'contract_id' => $contract->id,
                'reviewee_id' => $revieweeId,
                'review_direction' => $direction->value,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
                'criteria_scores' => $data['criteria_scores'] ?? null,
                'is_verified_deal' => true,
                'published_at' => $shouldPublishBoth ? $now : null,
                'is_approved' => true,
            ]);

            if ($shouldPublishBoth) {
                if ($counterReview->published_at === null) {
                    $counterReview->update(['published_at' => $now]);
                    $this->applyReviewCreditImpact($counterReview);
                }

                $this->applyReviewCreditImpact($review);
            }

            return $review->fresh(['reviewer:id,name', 'reviewee:id,name']);
        });
    }

    public function publishReviewAndApplyImpact(Review $review): void
    {
        if ($review->published_at !== null) {
            return;
        }

        DB::transaction(function () use ($review): void {
            $review->update(['published_at' => now()]);
            $this->applyReviewCreditImpact($review);
        });
    }

    public function contractReviews(int $userId, int $contractId): array
    {
        $contract = RentalContract::query()->findOrFail($contractId);

        if ((int) $contract->landlord_id !== $userId && (int) $contract->tenant_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض تقييمات هذا العقد.');
        }

        return Review::query()
            ->where('contract_id', $contractId)
            ->where(static function ($q) use ($userId): void {
                $q->whereNotNull('published_at')
                    ->orWhere('reviewer_id', $userId);
            })
            ->with(['reviewer:id,name', 'reviewee:id,name'])
            ->select([
                'id',
                'reviewer_id',
                'reviewee_id',
                'contract_id',
                'review_direction',
                'rating',
                'comment',
                'criteria_scores',
                'is_verified_deal',
                'published_at',
                'created_at',
            ])
            ->get()
            ->all();
    }

    public function userReviews(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Review::query()
            ->where('reviewee_id', $userId)
            ->published()
            ->with(['reviewer:id,name', 'ad:id,title,slug'])
            ->select([
                'id',
                'reviewer_id',
                'reviewee_id',
                'ad_id',
                'contract_id',
                'review_direction',
                'rating',
                'comment',
                'criteria_scores',
                'is_verified_deal',
                'published_at',
                'created_at',
            ])
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    private function applyReviewCreditImpact(Review $review): void
    {
        if (! $review->reviewee_id) {
            return;
        }

        if ((int) $review->rating >= 4) {
            $this->creditScoreService->recordEvent(
                (int) $review->reviewee_id,
                CreditScoreEventType::PositiveReview,
                reference: $review,
                reason: "تقييم إيجابي ({$review->rating}/5) على عقد موثق"
            );
        } elseif ((int) $review->rating <= 2) {
            $this->creditScoreService->recordEvent(
                (int) $review->reviewee_id,
                CreditScoreEventType::NegativeReview,
                reference: $review,
                reason: "تقييم منخفض ({$review->rating}/5) على عقد موثق"
            );
        }

        $this->creditScoreService->recalculateReviewMetrics((int) $review->reviewee_id);
    }
}
