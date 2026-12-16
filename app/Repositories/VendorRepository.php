<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\VendorRepositoryInterface;
use App\Models\Review;
use App\Models\VendorProfile;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Support\Facades\DB;

class VendorRepository implements VendorRepositoryInterface
{
    use AppliesSmartAdFilters;

    // بيانات المعلن — eager loading بدون أي حقول حساسة أو اشتراكات داخلية
    public function findById(int $id): ?object
    {
        $vendor = VendorProfile::where('id', $id)
            ->with([
                'user:id,name,avatar',
                'marketplace:id,name,slug',
            ])
            ->withCount([
                'reviews as approved_reviews_count' => static fn ($q) => $q->where('is_approved', true),
            ])
            ->withAvg([
                'reviews as approved_avg_rating' => static fn ($q) => $q->where('is_approved', true),
            ], 'rating')
            ->select([
                'id',
                'user_id',
                'marketplace_id',
                'vendor_type',
                'advertiser_role',
                'display_name',
                'company_name',
                'work_phone',
                'bio',
                'website',
                'is_verified',
                'is_direct_owner_verified',
                'owner_verified_at',
                'verification_status',
                'verification_level',
                'avg_rating',
                'reviews_count',
                'avg_response_minutes',
                'response_rate',
                'created_at',
            ])
            ->first();

        if ($vendor) {
            $vendor->reviews_count = (int) ($vendor->approved_reviews_count ?? 0);
            $vendor->avg_rating = $vendor->reviews_count > 0
                ? round((float) ($vendor->approved_avg_rating ?? 0), 2)
                : 0.0;
        }

        return $vendor;
    }

    public function findByUserId(int $userId): ?object
    {
        return VendorProfile::where('user_id', $userId)
            ->with(['user:id,name,avatar', 'marketplace:id,name,slug', 'activeSubscription.plan:id,name'])
            ->select([
                'id',
                'user_id',
                'marketplace_id',
                'vendor_type',
                'advertiser_role',
                'display_name',
                'company_name',
                'work_phone',
                'whatsapp',
                'bio',
                'website',
                'is_verified',
                'is_direct_owner_verified',
                'owner_verified_at',
                'verification_status',
                'verification_level',
            ])
            ->first();
    }

    public function update(int $id, array $data): object
    {
        $vendor = VendorProfile::findOrFail($id);
        $vendor->update($data);

        return $vendor->fresh(['user:id,name,avatar', 'marketplace:id,name,slug']);
    }

    // إعلانات المعلن مع الفلاتر بنفس صيغة بطاقة العرض الموحدة
    public function getAds(int $vendorId, array $filters = []): object
    {
        $vendorUserId = VendorProfile::where('id', $vendorId)->value('user_id');

        $query = $this->baseAdCardQuery()
            ->where(static function ($q) use ($vendorId, $vendorUserId): void {
                $q->where('ads.vendor_profile_id', $vendorId);
                if ($vendorUserId !== null) {
                    $q->orWhere(static function ($sub) use ($vendorUserId): void {
                        $sub->whereNull('ads.vendor_profile_id')
                            ->where('ads.user_id', (int) $vendorUserId);
                    });
                }
            });

        if (! empty($filters['city_id'])) {
            $query->where('cities.id', (int) $filters['city_id']);
        }

        $this->applySmartFilters($query, $filters);

        if (! empty($filters['fields']) && is_array($filters['fields'])) {
            foreach ($filters['fields'] as $key => $value) {
                $query->whereExists(static function ($q) use ($key, $value): void {
                    $q->select(DB::raw(1))
                        ->from('ad_field_values')
                        ->join('marketplace_fields', 'marketplace_fields.id', '=', 'ad_field_values.field_id')
                        ->whereColumn('ad_field_values.ad_id', 'ads.id')
                        ->where('marketplace_fields.key', $key)
                        ->where('ad_field_values.value', $value);
                });
            }
        }

        $sort = $filters['sort'] ?? 'latest';
        if ($sort === 'most_viewed') {
            $query->orderByDesc('ads.views_count');
        } else {
            $this->applySmartSorting($query, $sort);
        }

        $result = $query->paginate(12);

        collect($result->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $result;
    }

    // تقييمات المعلن — eager loading مع إرجاع مصفوفة آمنة قابلة للكاش
    public function getReviews(int $vendorId): object
    {
        return Review::where('vendor_profile_id', $vendorId)
            ->where('is_approved', true)
            ->with('reviewer:id,name,avatar')
            ->select(['id', 'reviewer_id', 'rating', 'comment', 'is_verified_deal', 'is_verified_interaction', 'created_at'])
            ->latest()
            ->paginate(10)
            ->through(static fn (Review $review): array => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'is_verified_deal' => (bool) $review->is_verified_deal,
                'is_verified_interaction' => (bool) $review->is_verified_interaction,
                'created_at' => $review->created_at?->toISOString(),
                'reviewer' => $review->reviewer ? [
                    'id' => $review->reviewer->id,
                    'name' => $review->reviewer->name,
                    'avatar_url' => $review->reviewer->avatar_url,
                ] : null,
            ]);
    }
}
