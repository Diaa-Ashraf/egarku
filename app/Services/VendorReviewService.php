<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\Ad;
use App\Models\ContactLog;
use App\Models\RentalContract;
use App\Models\Review;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class VendorReviewService
{
    /**
     * Create a verified vendor review only if the reviewer had an active/completed contract
     * or a real platform contact log with the vendor.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeVerifiedReview(int $vendorId, int $reviewerId, array $data): Review
    {
        $vendor = VendorProfile::query()
            ->select(['id', 'user_id', 'display_name'])
            ->findOrFail($vendorId);

        if ((int) $vendor->user_id === $reviewerId) {
            throw new AccessDeniedHttpException('لا يمكنك تقييم حسابك الشخصي.');
        }

        $adId = isset($data['ad_id']) ? (int) $data['ad_id'] : null;
        if ($adId !== null) {
            $adBelongsToVendor = Ad::query()
                ->where('id', $adId)
                ->where(static function ($q) use ($vendor): void {
                    $q->where('vendor_profile_id', $vendor->id)
                        ->orWhere('user_id', $vendor->user_id);
                })
                ->exists();

            if (! $adBelongsToVendor) {
                throw ValidationException::withMessages([
                    'ad_id' => ['الإعلان المحدد لا ينتمي لهذا المعلن.'],
                ]);
            }
        }

        $hasVerifiedDeal = RentalContract::query()
            ->where('landlord_id', $vendor->user_id)
            ->where('tenant_id', $reviewerId)
            ->whereIn('status', [ContractStatus::Active->value, ContractStatus::Completed->value])
            ->exists();

        $hasVerifiedInteraction = ContactLog::query()
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $vendor->user_id)
            ->where('contact_logs.user_id', $reviewerId)
            ->where(static function ($q): void {
                $q->whereNotNull('contact_logs.first_responded_at')
                    ->orWhereIn('contact_logs.contact_type', ['whatsapp', 'phone', 'inquiry']);
            })
            ->exists();

        if (! $hasVerifiedDeal && ! $hasVerifiedInteraction) {
            throw new AccessDeniedHttpException(
                'يمكن التقييم فقط بعد التواصل الفعلي مع المعلن أو إتمام عقد عبر المنصة.'
            );
        }

        $duplicate = Review::query()
            ->where('reviewer_id', $reviewerId)
            ->where('vendor_profile_id', $vendor->id)
            ->when(
                $adId !== null,
                static fn ($q) => $q->where('ad_id', $adId),
                static fn ($q) => $q->whereNull('ad_id')
            )
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'rating' => ['لقد قمت بإضافة تقييم لهذا المعلن مسبقاً.'],
            ]);
        }

        $review = DB::transaction(static function () use ($reviewerId, $vendor, $adId, $data, $hasVerifiedDeal): Review {
            $review = Review::create([
                'reviewer_id' => $reviewerId,
                'vendor_profile_id' => $vendor->id,
                'ad_id' => $adId,
                'reviewee_id' => $vendor->user_id,
                'rating' => (int) $data['rating'],
                'comment' => (string) $data['comment'],
                'is_verified_deal' => $hasVerifiedDeal,
                'is_verified_interaction' => ! $hasVerifiedDeal,
                'published_at' => now(),
                'is_approved' => true,
            ]);

            $stats = DB::table('reviews')
                ->where('vendor_profile_id', $vendor->id)
                ->where('is_approved', true)
                ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
                ->first();

            DB::table('vendor_profiles')
                ->where('id', $vendor->id)
                ->update([
                    'avg_rating' => round((float) ($stats?->avg_rating ?? 0), 2),
                    'reviews_count' => (int) ($stats?->total ?? 0),
                    'updated_at' => now(),
                ]);

            return $review->load('reviewer:id,name,avatar');
        });

        Cache::forget("vendor_profile_{$vendor->user_id}");
        CacheVersion::bump('vendors', 'ads', 'dashboard');

        UserNotification::send([
            'user_id' => $vendor->user_id,
            'type' => UserNotification::TYPE_NEW_REVIEW,
            'title' => 'تقييم موثّق جديد لحسابك',
            'body' => "حصلت على تقييم {$review->rating} نجوم من أحد العملاء الموثقين.",
            'related_id' => $review->id,
            'related_type' => Review::class,
            'data' => [
                'review_id' => $review->id,
                'ad_id' => $adId,
            ],
        ]);

        return $review;
    }
}
