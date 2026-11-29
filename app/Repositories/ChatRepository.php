<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\ChatRepositoryInterface;
use App\Support\CacheVersion;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChatRepository implements ChatRepositoryInterface
{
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
                $adStats = DB::table('ads')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->selectRaw("
                        COUNT(*) as total_ads,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_ads,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_ads,
                        SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_ads,
                        COALESCE(SUM(views_count), 0) as total_views,
                        COALESCE(SUM(contacts_count), 0) as total_contacts
                    ")
                    ->first();

                $topAds = DB::table('ads')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->select([
                        'id',
                        'title',
                        'views_count',
                        'contacts_count',
                        'status',
                    ])
                    ->orderByDesc('views_count')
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
                    'total_views' => (int) ($adStats?->total_views ?? 0),
                    'total_contacts' => (int) ($adStats?->total_contacts ?? 0),
                    'top_performing_ads' => $topAds->toArray(),
                    'contacts_breakdown' => $contactsBreakdown,
                ];
            }
        );
    }

    private function cachedFallbackAds(?int $marketplaceId, ?int $cityId, int $limit): Collection
    {
        return CacheVersion::remember(
            'ads',
            'chat_fallback_ads',
            ['marketplace_id' => $marketplaceId, 'city_id' => $cityId, 'limit' => $limit],
            300,
            function () use ($marketplaceId, $cityId, $limit): Collection {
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
            ->whereNull('ads.deleted_at');

        if ($marketplaceId) {
            $query->where('ads.marketplace_id', $marketplaceId);
        }

        if ($cityId) {
            $query->where('cities.id', $cityId);
        }

        return $query;
    }
}
