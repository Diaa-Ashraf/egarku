<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Support\Collection;

interface ChatRepositoryInterface
{
    /**
     * Fetch latest active ads for AI prompt context.
     */
    public function getAdsContext(?int $marketplaceId, ?int $cityId, int $limit = 20): Collection;

    /**
     * Search active ads by keywords with featured/latest fallback.
     */
    public function searchAdsByKeywords(array $keywords, ?int $cityId, ?int $marketplaceId, int $limit = 12): Collection;

    /**
     * Search active ads applying structured parsed constraints before falling back to top listings.
     *
     * @param  array<int, string>  $keywords
     * @param  array<string, mixed>  $constraints
     * @return array{ads: Collection, exact_match: bool}
     */
    public function searchAdsByConstraints(array $keywords, array $constraints, ?int $cityId, ?int $marketplaceId, int $limit = 12): array;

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
    public function getMarketSummary(?int $marketplaceId, ?int $cityId): array;

    /**
     * Fetch vendor performance stats for analytics.
     */
    public function getVendorStats(int $userId): array;

    /**
     * Fetch vendor ads alongside cached area/city market pricing benchmarks.
     *
     * @return array{vendor_ads: \Illuminate\Support\Collection, area_benchmarks: array<int, object>, city_benchmarks: array<int, object>}
     */
    public function getVendorPricingInsights(int $userId): array;
}
