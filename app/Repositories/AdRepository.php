<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\AdRepositoryInterface;
use App\Models\Ad;
use App\Models\Review;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Support\Facades\DB;

class AdRepository implements AdRepositoryInterface
{
    use AppliesSmartAdFilters;

    public function findById(int $id): ?object
    {
        $ad = Ad::where('id', $id)
            ->where('status', 'active')
            ->with([
                'images:id,ad_id,path,is_main,sort_order',
                'area:id,name,city_id',
                'area.city:id,name',
                'category:id,name,slug,parent_id',
                'category.parent:id,name,slug',
                'marketplace:id,name,slug',
                'amenities:id,marketplace_id,name,icon',
                'fieldValues.field:id,marketplace_id,key,name,type',
                'vendorProfile:id,user_id,marketplace_id,display_name,company_name,bio,website,avg_rating,reviews_count,avg_response_minutes,response_rate,is_verified,vendor_type,advertiser_role,is_direct_owner_verified,verification_level',
                'user:id,name,avatar,created_at',
            ])
            ->first();

        if ($ad) {
            if ($ad->vendorProfile) {
                if ($ad->user && (int) $ad->vendorProfile->user_id === (int) $ad->user_id) {
                    $ad->vendorProfile->setRelation('user', $ad->user);
                } elseif ($ad->vendorProfile->user_id) {
                    $ad->vendorProfile->load('user:id,name,avatar,created_at');
                }
            }

            $ad->setRelation(
                'reviews',
                Review::where('ad_id', $ad->id)
                    ->where('is_approved', true)
                    ->with('reviewer:id,name,avatar')
                    ->select(['id', 'ad_id', 'reviewer_id', 'rating', 'comment', 'is_verified_deal', 'is_verified_interaction', 'created_at'])
                    ->latest()
                    ->limit(20)
                    ->get()
            );
        }

        return $ad;
    }

    /**
     * @return array<int, object>
     */
    public function getSimilarAds(object $ad): array
    {
        return $this->baseAdCardQuery()
            ->where('ads.id', '!=', $ad->id)
            ->where('ads.category_id', $ad->category_id)
            ->orderByDesc('ads.is_featured')
            ->orderByDesc('ads.created_at')
            ->limit(6)
            ->get()
            ->transform(fn (object $item): object => $this->normalizeAdCardItem($item))
            ->values()
            ->all();
    }

    public function create(array $data): object
    {
        return Ad::create($data);
    }

    public function update(int $id, array $data): object
    {
        $ad = Ad::findOrFail($id);
        $ad->update($data);

        return $ad->fresh();
    }

    public function delete(int $id): bool
    {
        return Ad::findOrFail($id)->delete();
    }

    // increment مباشرة بدون load + save
    public function incrementViews(int $id): void
    {
        DB::table('ads')->where('id', $id)->increment('views_count');
    }

    public function incrementContacts(int $id): void
    {
        DB::table('ads')->where('id', $id)->increment('contacts_count');
    }
}
