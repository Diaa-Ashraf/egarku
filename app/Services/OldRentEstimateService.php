<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OldRentEstimateService
{
    /**
     * Estimate monthly market rent range from active Ejarku listings using progressive fallback.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function estimate(array $filters): array
    {
        $normalized = [
            'city_id' => isset($filters['city_id']) ? (int) $filters['city_id'] : null,
            'area_id' => isset($filters['area_id']) ? (int) $filters['area_id'] : null,
            'bedrooms_count' => isset($filters['bedrooms_count']) && $filters['bedrooms_count'] !== '' ? (int) $filters['bedrooms_count'] : null,
            'property_type' => ! empty($filters['property_type']) ? (string) $filters['property_type'] : null,
            'is_furnished' => array_key_exists('is_furnished', $filters) && $filters['is_furnished'] !== null && $filters['is_furnished'] !== ''
                ? filter_var($filters['is_furnished'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : null,
        ];

        return CacheVersion::remember(
            'ads',
            'old_rent_estimate',
            $normalized,
            180,
            function () use ($normalized): array {
                $scopeLabel = 'على مستوى المواصفات المحددة';
                $scopeLevel = 'exact';
                $useMonthlyOnly = true;

                $exactStats = $this->runStatsQuery($normalized, true);
                $sampleCount = (int) ($exactStats?->sample_count ?? 0);
                $selectedFilters = $normalized;
                $selectedStats = $exactStats;

                // Progressive fallback: keep area_id first before broadening to city or market
                $steps = [];

                if ($normalized['area_id'] !== null) {
                    if ($normalized['bedrooms_count'] !== null || $normalized['is_furnished'] !== null) {
                        $steps[] = [
                            'level' => 'area',
                            'label' => 'على مستوى الحي المحدد',
                            'filters' => [
                                'city_id' => $normalized['city_id'],
                                'area_id' => $normalized['area_id'],
                                'bedrooms_count' => null,
                                'property_type' => $normalized['property_type'],
                                'is_furnished' => null,
                            ],
                        ];
                    }

                    if ($normalized['property_type'] !== null) {
                        $steps[] = [
                            'level' => 'area',
                            'label' => 'على مستوى الحي (كل أنواع العقارات)',
                            'filters' => [
                                'city_id' => $normalized['city_id'],
                                'area_id' => $normalized['area_id'],
                                'bedrooms_count' => null,
                                'property_type' => null,
                                'is_furnished' => null,
                            ],
                        ];
                    }
                }

                if ($normalized['city_id'] !== null) {
                    if ($normalized['bedrooms_count'] !== null) {
                        $steps[] = [
                            'level' => 'city',
                            'label' => 'على مستوى المحافظة',
                            'filters' => [
                                'city_id' => $normalized['city_id'],
                                'area_id' => null,
                                'bedrooms_count' => $normalized['bedrooms_count'],
                                'property_type' => $normalized['property_type'],
                                'is_furnished' => null,
                            ],
                        ];
                    }

                    if (
                        $normalized['area_id'] !== null
                        || $normalized['bedrooms_count'] !== null
                        || $normalized['is_furnished'] !== null
                    ) {
                        $steps[] = [
                            'level' => 'city',
                            'label' => 'على مستوى المحافظة',
                            'filters' => [
                                'city_id' => $normalized['city_id'],
                                'area_id' => null,
                                'bedrooms_count' => null,
                                'property_type' => $normalized['property_type'],
                                'is_furnished' => null,
                            ],
                        ];
                    }
                }

                foreach ($steps as $step) {
                    $shouldTry = ($step['level'] === 'area' && $sampleCount === 0)
                        || ($step['level'] === 'city' && $sampleCount === 0);

                    if (! $shouldTry) {
                        break;
                    }

                    $stepStats = $this->runStatsQuery($step['filters'], true);
                    $stepCount = (int) ($stepStats?->sample_count ?? 0);

                    if ($stepCount > $sampleCount) {
                        $selectedFilters = $step['filters'];
                        $selectedStats = $stepStats;
                        $sampleCount = $stepCount;
                        $scopeLabel = $step['label'];
                        $scopeLevel = $step['level'];
                    }
                }

                // Broaden to entire monthly active market if still zero matching listings
                if ($sampleCount === 0) {
                    $marketFilters = [
                        'city_id' => null,
                        'area_id' => null,
                        'bedrooms_count' => null,
                        'property_type' => null,
                        'is_furnished' => null,
                    ];
                    $marketStats = $this->runStatsQuery($marketFilters, true);
                    if ((int) ($marketStats?->sample_count ?? 0) === 0) {
                        $useMonthlyOnly = false;
                        $marketStats = $this->runStatsQuery($marketFilters, false);
                    }
                    $selectedFilters = $marketFilters;
                    $selectedStats = $marketStats;
                    $sampleCount = (int) ($marketStats?->sample_count ?? 0);
                    $scopeLabel = 'على مستوى السوق الكلي';
                    $scopeLevel = 'market';
                }

                $avgRent = $sampleCount > 0 ? (int) round((float) ($selectedStats?->avg_rent ?? 0)) : 0;
                $minRent = $sampleCount > 0 ? (int) round((float) ($selectedStats?->min_rent ?? 0)) : 0;
                $maxRent = $sampleCount > 0 ? (int) round((float) ($selectedStats?->max_rent ?? 0)) : 0;

                $sampleAds = $sampleCount > 0
                    ? $this->buildBaseQuery($selectedFilters, $useMonthlyOnly)
                        ->select([
                            'ads.id',
                            'ads.title',
                            'ads.price',
                            'ads.price_unit',
                            'ads.bedrooms_count',
                            'ads.area_sqm',
                            'ads.share_slug',
                            'areas.name as area_name',
                            'cities.name as city_name',
                        ])
                        ->orderByDesc('ads.is_featured')
                        ->orderByDesc('ads.views_count')
                        ->limit(3)
                        ->get()
                        ->map(static fn (object $ad): array => [
                            'id' => (int) $ad->id,
                            'title' => (string) $ad->title,
                            'price' => (float) $ad->price,
                            'price_unit' => (string) ($ad->price_unit ?? 'monthly'),
                            'bedrooms_count' => $ad->bedrooms_count !== null ? (int) $ad->bedrooms_count : null,
                            'area_sqm' => $ad->area_sqm !== null ? (int) $ad->area_sqm : null,
                            'share_slug' => $ad->share_slug,
                            'area_name' => $ad->area_name,
                            'city_name' => $ad->city_name,
                        ])
                        ->all()
                    : [];

                return [
                    'sample_count' => $sampleCount,
                    'scope_level' => $scopeLevel,
                    'scope_label' => $scopeLabel,
                    'avg_rent' => $avgRent,
                    'min_rent' => $minRent,
                    'max_rent' => $maxRent,
                    'recommended_min' => $avgRent > 0 ? (int) round($avgRent * 0.9) : 0,
                    'recommended_max' => $avgRent > 0 ? (int) round($avgRent * 1.1) : 0,
                    'sample_ads' => $sampleAds,
                ];
            }
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function runStatsQuery(array $filters, bool $monthlyOnly): ?object
    {
        $priceExpr = $monthlyOnly
            ? 'ads.price'
            : AppliesSmartAdFilters::monthlyNormalizedPriceSql();

        return $this->buildBaseQuery($filters, $monthlyOnly)
            ->selectRaw("COUNT(*) as sample_count, AVG({$priceExpr}) as avg_rent, MIN({$priceExpr}) as min_rent, MAX({$priceExpr}) as max_rent")
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildBaseQuery(array $filters, bool $monthlyOnly): Builder
    {
        $query = DB::table('ads')
            ->leftJoin('areas', 'ads.area_id', '=', 'areas.id')
            ->leftJoin('cities', 'areas.city_id', '=', 'cities.id')
            ->where('ads.status', 'active')
            ->where(static function (Builder $q): void {
                $q->where('ads.availability_status', '!=', AvailabilityStatus::Rented->value)
                    ->orWhereNull('ads.availability_status');
            })
            ->whereNull('ads.deleted_at')
            ->where('ads.price', '>', 0);

        if ($monthlyOnly) {
            $query->where('ads.price_unit', 'monthly');
        }

        if ($filters['city_id'] !== null) {
            $query->where('areas.city_id', $filters['city_id']);
        }

        if ($filters['area_id'] !== null) {
            $query->where('ads.area_id', $filters['area_id']);
        }

        if ($filters['bedrooms_count'] !== null) {
            $query->where('ads.bedrooms_count', $filters['bedrooms_count']);
        }

        if ($filters['property_type'] !== null) {
            $query->where('ads.property_type', $filters['property_type']);
        }

        if ($filters['is_furnished'] !== null) {
            $query->where('ads.is_furnished', $filters['is_furnished']);
        }

        return $query;
    }
}
