<?php

namespace App\Repositories;

use App\Enums\AvailabilityStatus;
use App\Helpers\StorageUrlHelper;
use App\Interfaces\SearchRepositoryInterface;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SearchRepository implements SearchRepositoryInterface
{
    use AppliesSmartAdFilters;

    public function getActiveMarketplaces(): Collection
    {
        return Cache::remember('active_marketplaces_search', now()->addHours(12), function () {
            $marketplaces = DB::table('marketplaces')
                ->where('is_active', true)
                ->select(['id', 'name', 'slug', 'icon'])
                ->orderBy('sort_order')
                ->get();

            StorageUrlHelper::transformCollection($marketplaces, 'icon');

            return $marketplaces;
        });
    }

    public function getActiveCities(): Collection
    {
        return Cache::remember('active_cities_search', now()->addDay(), function () {
            return DB::table('cities')
                ->select(['id', 'name'])
                ->get();
        });
    }

    public function getActiveCategories(): Collection
    {
        return Cache::remember('active_categories_search', now()->addHours(12), function () {
            return DB::table('categories')
                ->select(['id', 'name', 'slug', 'marketplace_id'])
                ->get();
        });
    }

    public function searchAds(string $keyword, ?int $cityId, ?int $marketplaceId, int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        $query = DB::table('ads')
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->join('marketplaces', 'ads.marketplace_id', '=', 'marketplaces.id')
            ->join('categories', 'ads.category_id', '=', 'categories.id')
            ->leftJoin('vendor_profiles', 'vendor_profiles.id', '=', 'ads.vendor_profile_id')
            ->leftJoin('ad_images', function ($join) {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->where('ads.status', 'active')
            ->where(function ($q) {
                $q->where('ads.availability_status', AvailabilityStatus::Available->value)
                    ->orWhereNull('ads.availability_status');
            })
            ->whereNull('ads.deleted_at')
            ->select([
                'ads.id',
                'ads.title',
                'ads.share_slug',
                'ads.price',
                'ads.price_unit',
                'ads.is_featured',
                'ads.availability_status',
                'ads.property_type',
                'ads.bedrooms_count',
                'ads.bathrooms_count',
                'ads.area_sqm',
                'ads.finishing_type',
                'ads.is_furnished',
                'ads.available_from',
                'ads.min_rental_months',
                'ads.pets_allowed',
                'ads.has_parking',
                'ads.ownership_verified',
                'ads.is_b2b_ready',
                'ads.created_at',
                'areas.id          as area_id',
                'areas.name        as area_name',
                'cities.id         as city_id',
                'cities.name       as city_name',
                'marketplaces.id   as marketplace_id',
                'marketplaces.name as marketplace_name',
                'marketplaces.slug as marketplace_slug',
                'categories.name   as category_name',
                'vendor_profiles.is_direct_owner_verified as is_direct_owner_verified',
                'ad_images.path    as main_image',
            ]);

        if ($cityId) {
            $query->where('cities.id', $cityId);
        }

        if ($marketplaceId) {
            $query->where('ads.marketplace_id', $marketplaceId);
        }

        if (! empty($keyword)) {
            $words = array_filter(explode(' ', $keyword));
            $query->where(function ($q) use ($keyword, $words) {
                $q->where('ads.title', 'LIKE', "%{$keyword}%")
                    ->orWhere('ads.description', 'LIKE', "%{$keyword}%")
                    ->orWhere('categories.name', 'LIKE', "%{$keyword}%")
                    ->orWhere('marketplaces.name', 'LIKE', "%{$keyword}%")
                    ->orWhere('marketplaces.slug', 'LIKE', "%{$keyword}%")
                    ->orWhere('areas.name', 'LIKE', "%{$keyword}%");

                foreach ($words as $word) {
                    if (mb_strlen($word) >= 2) {
                        $q->orWhere('ads.title', 'LIKE', "%{$word}%")
                            ->orWhere('ads.description', 'LIKE', "%{$word}%")
                            ->orWhere('categories.name', 'LIKE', "%{$word}%")
                            ->orWhere('marketplaces.name', 'LIKE', "%{$word}%");
                    }
                }
            });
        }

        $this->applySmartFilters($query, $filters);
        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $paginator = $query->paginate($perPage);

        collect($paginator->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $paginator;
    }
}
