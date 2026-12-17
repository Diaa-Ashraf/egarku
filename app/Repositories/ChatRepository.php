<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\AvailabilityStatus;
use App\Helpers\StorageUrlHelper;
use App\Interfaces\ChatRepositoryInterface;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChatRepository implements ChatRepositoryInterface
{
    /**
     * Normalize and filter parsed constraints into active criteria and effective city ID.
     *
     * @param  array<string, mixed>  $constraints
     * @return array{effective_city_id: ?int, applied: array<string, mixed>, has_constraints: bool}
     */
    public static function normalizeConstraints(array $constraints, ?int $cityId): array
    {
        $effectiveCityId = $cityId ?: (! empty($constraints['city_id']) ? (int) $constraints['city_id'] : null);
        $applied = [];

        if ($effectiveCityId !== null) {
            $applied['city_id'] = $effectiveCityId;
        }

        if (! empty($constraints['preferred_area_ids']) && is_array($constraints['preferred_area_ids'])) {
            $areaIds = array_values(array_unique(array_filter(array_map('intval', $constraints['preferred_area_ids']))));
            sort($areaIds);
            if ($areaIds !== []) {
                $applied['preferred_area_ids'] = $areaIds;
            }
        }

        if (isset($constraints['budget_min']) && is_numeric($constraints['budget_min'])) {
            $applied['budget_min'] = (float) $constraints['budget_min'];
        }

        if (isset($constraints['budget_max']) && is_numeric($constraints['budget_max'])) {
            $applied['budget_max'] = (float) $constraints['budget_max'];
        }

        if ((isset($applied['budget_min']) || isset($applied['budget_max'])) && ! empty($constraints['price_unit'])) {
            $applied['price_unit'] = (string) $constraints['price_unit'];
        }

        if (isset($constraints['bedrooms_min']) && is_numeric($constraints['bedrooms_min'])) {
            $applied['bedrooms_min'] = (int) $constraints['bedrooms_min'];
        }

        if (isset($constraints['bedrooms_max']) && is_numeric($constraints['bedrooms_max'])) {
            $applied['bedrooms_max'] = (int) $constraints['bedrooms_max'];
        }

        if (array_key_exists('is_furnished', $constraints) && $constraints['is_furnished'] !== null) {
            $applied['is_furnished'] = (bool) $constraints['is_furnished'];
        }

        if (! empty($constraints['property_types']) && is_array($constraints['property_types'])) {
            $types = array_values(array_unique(array_map('strval', $constraints['property_types'])));
            sort($types);
            if ($types !== []) {
                $applied['property_types'] = $types;
            }
        }

        if (! empty($constraints['finishing_types']) && is_array($constraints['finishing_types'])) {
            $finishing = array_values(array_unique(array_map('strval', $constraints['finishing_types'])));
            sort($finishing);
            if ($finishing !== []) {
                $applied['finishing_types'] = $finishing;
            }
        }

        if (isset($constraints['rental_duration_months']) && is_numeric($constraints['rental_duration_months'])) {
            $applied['rental_duration_months'] = (int) $constraints['rental_duration_months'];
        }

        foreach (['pets_required', 'parking_required', 'is_for_students', 'is_for_expats', 'direct_owner_only'] as $flag) {
            if (! empty($constraints[$flag])) {
                $applied[$flag] = true;
            }
        }

        $sortBy = ! empty($constraints['sort_by']) && in_array($constraints['sort_by'], ['price_asc', 'price_desc'], true)
            ? (string) $constraints['sort_by']
            : null;

        return [
            'effective_city_id' => $effectiveCityId,
            'applied' => $applied,
            'has_constraints' => $applied !== [],
            'sort_by' => $sortBy,
        ];
    }

    /**
     * Fetch latest active ads for AI prompt context (cached per scope).
     */
    public function getAdsContext(?int $marketplaceId, ?int $cityId, int $limit = 20): Collection
    {
        return CacheVersion::remember(
            'ads',
            'chat_ads_context',
            ['marketplace_id' => $marketplaceId, 'city_id' => $cityId, 'limit' => $limit],
            300,
            function () use ($marketplaceId, $cityId, $limit): Collection {
                return $this->baseActiveAdsQuery($marketplaceId, $cityId)
                    ->select([
                        'ads.id',
                        'ads.title',
                        'ads.price',
                        'ads.price_unit',
                        'ads.is_featured',
                        'areas.name        as area_name',
                        'cities.name       as city_name',
                        'marketplaces.name as marketplace_name',
                        'categories.name   as category_name',
                    ])
                    ->orderByDesc('ads.is_featured')
                    ->orderByDesc('ads.created_at')
                    ->limit($limit)
                    ->get();
            }
        );
    }

    /**
     * Search active ads by keywords, falling back to cached top active listings when no keyword matches.
     */
    public function searchAdsByKeywords(array $keywords, ?int $cityId, ?int $marketplaceId, int $limit = 12): Collection
    {
        $limit = max(1, min(50, $limit));

        $usableKeywords = array_values(array_unique(array_filter(
            $keywords,
            static fn (mixed $word): bool => is_string($word) && mb_strlen($word) >= 2
        )));

        if (empty($usableKeywords)) {
            return $this->cachedFallbackAds($marketplaceId, $cityId, $limit);
        }

        $sortedKeywords = $usableKeywords;
        sort($sortedKeywords);

        $results = CacheVersion::remember(
            'ads',
            'chat_search_ads',
            [
                'keywords' => $sortedKeywords,
                'city_id' => $cityId,
                'marketplace_id' => $marketplaceId,
                'limit' => $limit,
            ],
            300,
            function () use ($sortedKeywords, $cityId, $marketplaceId, $limit): Collection {
                $rows = $this->activeAdsCardQuery($marketplaceId, $cityId)
                    ->where(function ($q) use ($sortedKeywords): void {
                        foreach ($sortedKeywords as $word) {
                            $escaped = addcslashes($word, '\\%_');
                            $q->orWhere('ads.title', 'LIKE', "%{$escaped}%")
                                ->orWhere('ads.description', 'LIKE', "%{$escaped}%")
                                ->orWhere('categories.name', 'LIKE', "%{$escaped}%")
                                ->orWhere('areas.name', 'LIKE', "%{$escaped}%");
                        }
                    })
                    ->orderByDesc('ads.is_featured')
                    ->orderByDesc('ads.created_at')
                    ->limit($limit)
                    ->get();

                StorageUrlHelper::transformCollection($rows, 'main_image');

                return $rows;
            }
        );

        if ($results->isEmpty()) {
            return $this->cachedFallbackAds($marketplaceId, $cityId, $limit);
        }

        return $results;
    }

    /**
     * Search active ads using normalized structured constraints with cached fallback on 0 matches.
     *
     * @param  array<int, string>  $keywords
     * @param  array<string, mixed>  $constraints
     * @return array{ads: Collection, exact_match: bool}
     */
    public function searchAdsByConstraints(array $keywords, array $constraints, ?int $cityId, ?int $marketplaceId, int $limit = 12): array
    {
        $limit = max(1, min(50, $limit));
        $normalized = self::normalizeConstraints($constraints, $cityId);
        $effectiveCityId = $normalized['effective_city_id'];
        $applied = $normalized['applied'];
        $hasConstraints = $normalized['has_constraints'];
        $sortBy = $normalized['sort_by'];

        $usableKeywords = array_values(array_unique(array_filter(
            $keywords,
            static fn (mixed $word): bool => is_string($word) && mb_strlen($word) >= 2
        )));
        sort($usableKeywords);

        $results = CacheVersion::remember(
            'ads',
            'chat_constrained_search',
            [
                'keywords' => $hasConstraints ? [] : $usableKeywords,
                'applied' => $applied,
                'city_id' => $effectiveCityId,
                'marketplace_id' => $marketplaceId,
                'limit' => $limit,
                'sort_by' => $sortBy,
            ],
            300,
            function () use ($applied, $usableKeywords, $hasConstraints, $effectiveCityId, $marketplaceId, $limit, $sortBy): Collection {
                $query = $this->activeAdsCardQuery($marketplaceId, $effectiveCityId);
                $monthlyPriceSql = AppliesSmartAdFilters::monthlyNormalizedPriceSql();
                $budgetUnit = (string) ($applied['price_unit'] ?? 'monthly');

                if (! empty($applied['preferred_area_ids'])) {
                    $query->whereIn('ads.area_id', $applied['preferred_area_ids']);
                }

                if (isset($applied['budget_min'])) {
                    $minMonthly = $this->toMonthlyAmount((float) $applied['budget_min'], $budgetUnit);
                    $query->whereRaw("({$monthlyPriceSql}) >= (? + 0.0)", [$minMonthly]);
                }

                if (isset($applied['budget_max'])) {
                    $maxMonthly = $this->toMonthlyAmount((float) $applied['budget_max'], $budgetUnit);
                    $query->whereRaw("({$monthlyPriceSql}) <= (? + 0.0)", [$maxMonthly]);
                }

                if (isset($applied['bedrooms_min'])) {
                    $query->where('ads.bedrooms_count', '>=', (int) $applied['bedrooms_min']);
                }

                if (isset($applied['bedrooms_max'])) {
                    $query->where('ads.bedrooms_count', '<=', (int) $applied['bedrooms_max']);
                }

                if (array_key_exists('is_furnished', $applied)) {
                    if ((bool) $applied['is_furnished']) {
                        $query->where(static function (Builder $q): void {
                            $q->where('ads.is_furnished', true)
                                ->orWhereIn('ads.finishing_type', ['furnished', 'furnished_modern', 'furnished_classic']);
                        });
                    } else {
                        $query->where('ads.is_furnished', false);
                    }
                }

                if (! empty($applied['property_types'])) {
                    $this->applyPropertyTypeFilter(
                        $query,
                        $applied['property_types'],
                        ! empty($applied['preferred_area_ids'])
                    );
                }

                if (! empty($applied['finishing_types'])) {
                    $query->whereIn('ads.finishing_type', $applied['finishing_types']);
                }

                if (isset($applied['rental_duration_months'])) {
                    $months = (int) $applied['rental_duration_months'];
                    $query->where(static function (Builder $q) use ($months): void {
                        $q->whereNull('ads.min_rental_months')
                            ->orWhere('ads.min_rental_months', '<=', $months);
                    });
                }

                if (! empty($applied['pets_required'])) {
                    $query->where('ads.pets_allowed', true);
                }

                if (! empty($applied['parking_required'])) {
                    $query->where('ads.has_parking', true);
                }

                if (! empty($applied['is_for_students'])) {
                    $query->where('ads.is_for_students', true);
                }

                if (! empty($applied['is_for_expats'])) {
                    $query->where('ads.is_for_expats', true);
                }

                if (! empty($applied['direct_owner_only'])) {
                    $query->where(static function (Builder $q): void {
                        $q->where('ads.ownership_verified', true)
                            ->orWhere('vendor_profiles.is_direct_owner_verified', true);
                    });
                }

                if (! $hasConstraints && ! empty($usableKeywords)) {
                    $query->where(function ($q) use ($usableKeywords): void {
                        foreach ($usableKeywords as $word) {
                            $escaped = addcslashes($word, '\\%_');
                            $q->orWhere('ads.title', 'LIKE', "%{$escaped}%")
                                ->orWhere('ads.description', 'LIKE', "%{$escaped}%")
                                ->orWhere('categories.name', 'LIKE', "%{$escaped}%")
                                ->orWhere('areas.name', 'LIKE', "%{$escaped}%");
                        }
                    });
                }

                if ($sortBy === 'price_asc') {
                    $query->orderByRaw("({$monthlyPriceSql}) ASC")
                        ->orderByDesc('ads.is_featured');
                } elseif ($sortBy === 'price_desc') {
                    $query->orderByRaw("({$monthlyPriceSql}) DESC")
                        ->orderByDesc('ads.is_featured');
                } else {
                    $query->orderByDesc('ads.is_featured')
                        ->orderByDesc('ads.created_at');
                }

                $rows = $query->limit($limit)->get();

                StorageUrlHelper::transformCollection($rows, 'main_image');

                return $rows;
            }
        );

        if ($results->isEmpty()) {
            $maxMonthlyBudget = isset($applied['budget_max'])
                ? $this->toMonthlyAmount((float) $applied['budget_max'], (string) ($applied['price_unit'] ?? 'monthly'))
                : null;
            $areaIds = $applied['preferred_area_ids'] ?? [];
            $propertyTypes = $applied['property_types'] ?? [];

            $fallbackCityId = $effectiveCityId;
            if ($fallbackCityId === null && $areaIds !== []) {
                $resolvedCityId = DB::table('areas')->whereIn('id', $areaIds)->value('city_id');
                $fallbackCityId = $resolvedCityId ? (int) $resolvedCityId : null;
            }

            return [
                'ads' => $this->cachedFallbackAds(
                    $marketplaceId,
                    $fallbackCityId,
                    $limit,
                    $maxMonthlyBudget,
                    $propertyTypes,
                    $hasConstraints,
                    $areaIds
                ),
                'exact_match' => false,
            ];
        }

        return [
            'ads' => $results,
            'exact_match' => true,
        ];
    }

    /**
     * Fetch cached market statistics summary for AI & fallback analysis.
     *
     * @return array{
     *     total_active_ads: int,
     *     avg_price: float,
     *     min_price: float,
     *     max_price: float,
     *     top_cities: array<int, array{name: string, ads_count: int}>,
     *     top_categories: array<int, array{name: string, ads_count: int}>
     * }
     */
    public function getMarketSummary(?int $marketplaceId, ?int $cityId): array
    {
        return CacheVersion::remember(
            'ads',
            'chat_market_summary',
            ['marketplace_id' => $marketplaceId, 'city_id' => $cityId],
            300,
            function () use ($marketplaceId, $cityId): array {
                $aggregate = $this->baseActiveAdsQuery($marketplaceId, $cityId)
                    ->selectRaw('
                        COUNT(*) as total_active_ads,
                        COALESCE(ROUND(AVG(ads.price), 2), 0) as avg_price,
                        COALESCE(MIN(ads.price), 0) as min_price,
                        COALESCE(MAX(ads.price), 0) as max_price
                    ')
                    ->first();

                $topCities = $this->baseActiveAdsQuery($marketplaceId, $cityId)
                    ->selectRaw('cities.name as name, COUNT(*) as ads_count')
                    ->groupBy('cities.id', 'cities.name')
                    ->orderByDesc('ads_count')
                    ->limit(5)
                    ->get()
                    ->map(static fn (object $row): array => [
                        'name' => (string) $row->name,
                        'ads_count' => (int) $row->ads_count,
                    ])
                    ->all();

                $topCategories = $this->baseActiveAdsQuery($marketplaceId, $cityId)
                    ->selectRaw('categories.name as name, COUNT(*) as ads_count')
                    ->groupBy('categories.id', 'categories.name')
                    ->orderByDesc('ads_count')
                    ->limit(5)
                    ->get()
                    ->map(static fn (object $row): array => [
                        'name' => (string) $row->name,
                        'ads_count' => (int) $row->ads_count,
                    ])
                    ->all();

                return [
                    'total_active_ads' => (int) ($aggregate?->total_active_ads ?? 0),
                    'avg_price' => (float) ($aggregate?->avg_price ?? 0),
                    'min_price' => (float) ($aggregate?->min_price ?? 0),
                    'max_price' => (float) ($aggregate?->max_price ?? 0),
                    'top_cities' => $topCities,
                    'top_categories' => $topCategories,
                ];
            }
        );
    }

    /**
     * Fetch cached per-user vendor performance stats for analytics.
     */
    public function getVendorStats(int $userId): array
    {
        return CacheVersion::remember(
            'dashboard',
            'chat_vendor_stats',
            ['user_id' => $userId],
            120,
            static function () use ($userId): array {
                $staleThreshold = now()->subDays(7)->toDateTimeString();

                $adStats = DB::table('ads')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->selectRaw("
                        COUNT(*) as total_ads,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_ads,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_ads,
                        SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_ads,
                        SUM(CASE WHEN status = 'active' AND is_featured = 0 THEN 1 ELSE 0 END) as unfeatured_active_count,
                        SUM(CASE WHEN status = 'active' AND (last_availability_confirmed_at IS NULL OR last_availability_confirmed_at < ?) THEN 1 ELSE 0 END) as stale_availability_count,
                        COALESCE(SUM(views_count), 0) as total_views,
                        COALESCE(SUM(contacts_count), 0) as total_contacts
                    ", [$staleThreshold])
                    ->first();

                $lowImageAdsCount = DB::query()
                    ->fromSub(
                        DB::table('ads')
                            ->leftJoin('ad_images', 'ad_images.ad_id', '=', 'ads.id')
                            ->where('ads.user_id', $userId)
                            ->where('ads.status', 'active')
                            ->whereNull('ads.deleted_at')
                            ->groupBy('ads.id')
                            ->havingRaw('COUNT(ad_images.id) < 5')
                            ->select('ads.id'),
                        'low_img_ads'
                    )
                    ->count();

                $topAds = DB::table('ads')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->select([
                        'id',
                        'title',
                        'views_count',
                        'contacts_count',
                        'status',
                        'is_featured',
                    ])
                    ->orderByDesc('views_count')
                    ->limit(3)
                    ->get();

                $lowestAds = DB::table('ads')
                    ->where('user_id', $userId)
                    ->where('status', 'active')
                    ->whereNull('deleted_at')
                    ->select([
                        'id',
                        'title',
                        'views_count',
                        'contacts_count',
                        'is_featured',
                    ])
                    ->selectRaw('(SELECT COUNT(*) FROM ad_images WHERE ad_images.ad_id = ads.id) as images_count')
                    ->orderBy('views_count')
                    ->orderBy('contacts_count')
                    ->limit(3)
                    ->get();

                $contactsBreakdown = DB::table('contact_logs')
                    ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
                    ->where('ads.user_id', $userId)
                    ->whereNull('ads.deleted_at')
                    ->selectRaw('contact_logs.contact_type, COUNT(*) as count')
                    ->groupBy('contact_logs.contact_type')
                    ->get()
                    ->pluck('count', 'contact_type')
                    ->toArray();

                return [
                    'total_ads' => (int) ($adStats?->total_ads ?? 0),
                    'active_ads' => (int) ($adStats?->active_ads ?? 0),
                    'pending_ads' => (int) ($adStats?->pending_ads ?? 0),
                    'expired_ads' => (int) ($adStats?->expired_ads ?? 0),
                    'unfeatured_active_count' => (int) ($adStats?->unfeatured_active_count ?? 0),
                    'stale_availability_count' => (int) ($adStats?->stale_availability_count ?? 0),
                    'low_image_ads_count' => (int) $lowImageAdsCount,
                    'total_views' => (int) ($adStats?->total_views ?? 0),
                    'total_contacts' => (int) ($adStats?->total_contacts ?? 0),
                    'top_performing_ads' => $topAds->toArray(),
                    'lowest_performing_ads' => $lowestAds->toArray(),
                    'contacts_breakdown' => $contactsBreakdown,
                ];
            }
        );
    }

    /**
     * Fetch vendor latest ads and batched area/city active market pricing benchmarks.
     *
     * @return array{vendor_ads: Collection, area_benchmarks: array<int, object>, city_benchmarks: array<int, object>}
     */
    public function getVendorPricingInsights(int $userId): array
    {
        return CacheVersion::remember(
            'dashboard',
            'chat_vendor_pricing',
            ['user_id' => $userId],
            120,
            function () use ($userId): array {
                $vendorAds = DB::table('ads')
                    ->leftJoin('areas', 'ads.area_id', '=', 'areas.id')
                    ->leftJoin('cities', 'areas.city_id', '=', 'cities.id')
                    ->where('ads.user_id', $userId)
                    ->whereNull('ads.deleted_at')
                    ->select([
                        'ads.id',
                        'ads.title',
                        'ads.price',
                        'ads.price_unit',
                        'ads.status',
                        'areas.id as area_id',
                        'areas.name as area_name',
                        'cities.id as city_id',
                        'cities.name as city_name',
                    ])
                    ->orderByDesc('ads.created_at')
                    ->limit(3)
                    ->get();

                if ($vendorAds->isEmpty()) {
                    return [
                        'vendor_ads' => collect(),
                        'area_benchmarks' => [],
                        'city_benchmarks' => [],
                    ];
                }

                $normalizedSql = AppliesSmartAdFilters::monthlyNormalizedPriceSql();
                $areaIds = $vendorAds->pluck('area_id')->filter()->unique()->values()->all();
                $cityIds = $vendorAds->pluck('city_id')->filter()->unique()->values()->all();

                $areaBenchmarks = $areaIds !== []
                    ? DB::table('ads')
                        ->where('status', 'active')
                        ->whereNull('deleted_at')
                        ->whereIn('area_id', $areaIds)
                        ->groupBy('area_id')
                        ->selectRaw("area_id, COUNT(*) as total, COALESCE(AVG({$normalizedSql}), 0) as avg_price")
                        ->get()
                        ->keyBy('area_id')
                        ->all()
                    : [];

                $cityBenchmarks = $cityIds !== []
                    ? DB::table('ads')
                        ->join('areas', 'ads.area_id', '=', 'areas.id')
                        ->where('ads.status', 'active')
                        ->whereNull('ads.deleted_at')
                        ->whereIn('areas.city_id', $cityIds)
                        ->groupBy('areas.city_id')
                        ->selectRaw("areas.city_id as city_id, COUNT(*) as total, COALESCE(AVG({$normalizedSql}), 0) as avg_price")
                        ->get()
                        ->keyBy('city_id')
                        ->all()
                    : [];

                return [
                    'vendor_ads' => $vendorAds,
                    'area_benchmarks' => $areaBenchmarks,
                    'city_benchmarks' => $cityBenchmarks,
                ];
            }
        );
    }

    /**
     * @param  array<int, string>  $propertyTypes
     * @param  array<int, int>  $areaIds
     */
    private function cachedFallbackAds(
        ?int $marketplaceId,
        ?int $cityId,
        int $limit,
        ?float $maxMonthlyBudget = null,
        array $propertyTypes = [],
        bool $hasConstraints = false,
        array $areaIds = []
    ): Collection {
        sort($propertyTypes);
        $sortedAreaIds = array_values(array_unique(array_map('intval', $areaIds)));
        sort($sortedAreaIds);

        return CacheVersion::remember(
            'ads',
            'chat_fallback_ads',
            [
                'marketplace_id' => $marketplaceId,
                'city_id' => $cityId,
                'limit' => $limit,
                'max_monthly' => $maxMonthlyBudget,
                'property_types' => $propertyTypes,
                'has_constraints' => $hasConstraints,
                'area_ids' => $sortedAreaIds,
            ],
            300,
            function () use ($marketplaceId, $cityId, $limit, $maxMonthlyBudget, $propertyTypes, $hasConstraints): Collection {
                $monthlyPriceSql = AppliesSmartAdFilters::monthlyNormalizedPriceSql();

                if ($maxMonthlyBudget !== null && $maxMonthlyBudget > 0) {
                    $boundedQuery = $this->activeAdsCardQuery($marketplaceId, $cityId)
                        ->whereRaw("({$monthlyPriceSql}) <= (? + 0.0)", [$maxMonthlyBudget * 1.5]);

                    if ($propertyTypes !== []) {
                        $boundedQuery->whereIn('ads.property_type', $propertyTypes);
                    }

                    $bounded = $boundedQuery
                        ->orderByRaw("ABS(({$monthlyPriceSql}) - ?)", [$maxMonthlyBudget])
                        ->orderByDesc('ads.is_featured')
                        ->limit($limit)
                        ->get();

                    if ($bounded->isNotEmpty()) {
                        StorageUrlHelper::transformCollection($bounded, 'main_image');

                        return $bounded;
                    }

                    if ($propertyTypes !== []) {
                        $anyTypeBounded = $this->activeAdsCardQuery($marketplaceId, $cityId)
                            ->whereRaw("({$monthlyPriceSql}) <= (? + 0.0)", [$maxMonthlyBudget * 1.5])
                            ->orderByRaw("ABS(({$monthlyPriceSql}) - ?)", [$maxMonthlyBudget])
                            ->orderByDesc('ads.is_featured')
                            ->limit($limit)
                            ->get();

                        if ($anyTypeBounded->isNotEmpty()) {
                            StorageUrlHelper::transformCollection($anyTypeBounded, 'main_image');

                            return $anyTypeBounded;
                        }
                    }

                    if ($hasConstraints) {
                        return collect();
                    }
                }

                if ($hasConstraints && ($cityId !== null || $propertyTypes !== [])) {
                    $scopedQuery = $this->activeAdsCardQuery($marketplaceId, $cityId);

                    if ($propertyTypes !== []) {
                        $scopedQuery->whereIn('ads.property_type', $propertyTypes);
                    }

                    $scoped = $scopedQuery
                        ->orderByDesc('ads.is_featured')
                        ->orderByDesc('ads.created_at')
                        ->limit($limit)
                        ->get();

                    StorageUrlHelper::transformCollection($scoped, 'main_image');

                    return $scoped;
                }

                $results = $this->activeAdsCardQuery($marketplaceId, $cityId)
                    ->orderByDesc('ads.is_featured')
                    ->orderByDesc('ads.created_at')
                    ->limit($limit)
                    ->get();

                StorageUrlHelper::transformCollection($results, 'main_image');

                return $results;
            }
        );
    }

    private function activeAdsCardQuery(?int $marketplaceId, ?int $cityId): Builder
    {
        return $this->baseActiveAdsQuery($marketplaceId, $cityId)
            ->leftJoin('vendor_profiles', 'ads.vendor_profile_id', '=', 'vendor_profiles.id')
            ->leftJoin('ad_images', function ($join): void {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->select([
                'ads.id',
                'ads.title',
                'ads.price',
                'ads.price_unit',
                'ads.is_featured',
                'ads.created_at',
                'areas.name        as area_name',
                'cities.name       as city_name',
                'marketplaces.name as marketplace_name',
                'categories.name   as category_name',
                'ad_images.path    as main_image',
            ]);
    }

    private function baseActiveAdsQuery(?int $marketplaceId, ?int $cityId): Builder
    {
        $query = DB::table('ads')
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->join('marketplaces', 'ads.marketplace_id', '=', 'marketplaces.id')
            ->join('categories', 'ads.category_id', '=', 'categories.id')
            ->where('ads.status', 'active')
            ->where(static function (Builder $q): void {
                $q->where('ads.availability_status', AvailabilityStatus::Available->value)
                    ->orWhereNull('ads.availability_status');
            })
            ->whereNull('ads.deleted_at');

        if ($marketplaceId) {
            $query->where('ads.marketplace_id', $marketplaceId);
        }

        if ($cityId) {
            $query->where('cities.id', $cityId);
        }

        return $query;
    }

    private function applyPropertyTypeFilter(Builder $query, array $propertyTypes, bool $hasAreaFilter): void
    {
        $arabicTypeTerms = [
            'apartment' => ['شقة', 'شقه', 'شقق', 'سكن'],
            'villa' => ['فيلا', 'فيلات'],
            'duplex' => ['دوبلكس'],
            'studio' => ['استوديو', 'ستوديو'],
            'room' => ['غرفة', 'غرفه', 'غرف', 'سرير'],
            'chalet' => ['شاليه', 'شاليهات'],
            'office' => ['مكتب', 'مكاتب'],
            'shop' => ['محل', 'محلات'],
        ];

        $terms = [];
        foreach ($propertyTypes as $type) {
            foreach ($arabicTypeTerms[$type] ?? [] as $term) {
                $terms[] = $term;
            }
        }
        $terms = array_values(array_unique($terms));

        $query->where(static function (Builder $q) use ($propertyTypes, $terms, $hasAreaFilter): void {
            $q->whereIn('ads.property_type', $propertyTypes)
                ->orWhere(static function (Builder $nullQ) use ($terms, $hasAreaFilter, $propertyTypes): void {
                    // User-submitted ads via the frontend leave property_type NULL unless room rental is enabled.
                    $nullQ->whereNull('ads.property_type');

                    if ($hasAreaFilter && in_array('apartment', $propertyTypes, true)) {
                        return;
                    }

                    if ($terms !== []) {
                        $nullQ->where(static function (Builder $termQ) use ($terms): void {
                            foreach ($terms as $term) {
                                $escaped = addcslashes($term, '\\%_');
                                $termQ->orWhere('ads.title', 'LIKE', "%{$escaped}%")
                                    ->orWhere('categories.name', 'LIKE', "%{$escaped}%");
                            }
                        });
                    }
                });
        });
    }

    private function toMonthlyAmount(float $amount, string $unit): float
    {
        return match ($unit) {
            'daily' => $amount * 30.0,
            'weekly' => $amount * 4.0,
            'yearly' => $amount / 12.0,
            default => $amount,
        };
    }
}
