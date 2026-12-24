<?php

declare(strict_types=1);

namespace App\Traits;

use App\Enums\AvailabilityStatus;
use App\Helpers\StorageUrlHelper;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

trait AppliesSmartAdFilters
{
    /**
     * Shared ad card base query enforcing active status, availability, and card display columns.
     */
    protected function baseAdCardQuery(bool $withCategory = true, bool $withMarketplace = true): Builder
    {
        $columns = [
            'ads.id',
            'ads.title',
            'ads.share_slug',
            'ads.price',
            'ads.price_unit',
            'ads.marketplace_id',
            'ads.category_id',
            'ads.is_featured',
            'ads.bedrooms_count',
            'ads.bathrooms_count',
            'ads.area_sqm',
            'ads.property_type',
            'ads.finishing_type',
            'ads.is_furnished',
            'ads.is_for_expats',
            'ads.is_for_students',
            'ads.available_from',
            'ads.min_rental_months',
            'ads.pets_allowed',
            'ads.has_parking',
            'ads.ownership_verified',
            'ads.is_verified_listing',
            'ads.availability_status',
            'ads.availability_updated_at',
            'ads.last_availability_confirmed_at',
            'ads.is_b2b_ready',
            'ads.virtual_tour_url',
            'ads.created_at',
            'ads.updated_at',
            'areas.id as area_id',
            'areas.name as area_name',
            'cities.id as city_id',
            'cities.name as city_name',
            'vendor_profiles.display_name as vendor_name',
            'vendor_profiles.is_verified as vendor_is_verified',
            'vendor_profiles.is_direct_owner_verified as is_direct_owner_verified',
            'users.name as user_name',
            'users.avatar as user_avatar',
            'ad_images.path as main_image',
        ];

        $query = DB::table('ads')
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->leftJoin('vendor_profiles', 'vendor_profiles.id', '=', 'ads.vendor_profile_id')
            ->leftJoin('users', 'users.id', '=', 'ads.user_id')
            ->leftJoin('ad_images', static function (JoinClause $join): void {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            });

        if ($withCategory) {
            $query->leftJoin('categories', 'ads.category_id', '=', 'categories.id');
            $columns[] = 'categories.name as category_name';
            $columns[] = 'categories.slug as category_slug';
        }

        if ($withMarketplace) {
            $query->leftJoin('marketplaces', 'ads.marketplace_id', '=', 'marketplaces.id');
            $columns[] = 'marketplaces.name as marketplace_name';
            $columns[] = 'marketplaces.slug as marketplace_slug';
        }

        return $query
            ->where('ads.status', 'active')
            ->where(static function (Builder $q): void {
                $q->where('ads.availability_status', AvailabilityStatus::Available->value)
                    ->orWhereNull('ads.availability_status');
            })
            ->whereNull('ads.deleted_at')
            ->select($columns);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applySmartFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['area_id'])) {
            $query->where('ads.area_id', (int) $filters['area_id']);
        }

        if (! empty($filters['area_ids']) && is_array($filters['area_ids'])) {
            $areaIds = array_values(array_filter(array_map('intval', $filters['area_ids'])));
            if ($areaIds !== []) {
                $query->whereIn('ads.area_id', $areaIds);
            }
        }

        if (! empty($filters['category_id'])) {
            $query->where('ads.category_id', (int) $filters['category_id']);
        }

        $priceUnitSet = ! empty($filters['price_unit']);
        $normalizedPriceSql = self::monthlyNormalizedPriceSql();

        if (isset($filters['price_min']) && $filters['price_min'] !== '' && $filters['price_min'] !== null) {
            if ($priceUnitSet) {
                $query->where('ads.price', '>=', (float) $filters['price_min']);
            } else {
                $query->whereRaw("({$normalizedPriceSql}) >= (? + 0.0)", [(float) $filters['price_min']]);
            }
        }

        if (isset($filters['price_max']) && $filters['price_max'] !== '' && $filters['price_max'] !== null) {
            if ($priceUnitSet) {
                $query->where('ads.price', '<=', (float) $filters['price_max']);
            } else {
                $query->whereRaw("({$normalizedPriceSql}) <= (? + 0.0)", [(float) $filters['price_max']]);
            }
        }

        if ($priceUnitSet) {
            $query->where('ads.price_unit', $filters['price_unit']);
        }

        if (isset($filters['bedrooms']) && $filters['bedrooms'] !== '' && $filters['bedrooms'] !== null) {
            $bedrooms = (int) $filters['bedrooms'];
            if ($bedrooms >= 4) {
                $query->where('ads.bedrooms_count', '>=', $bedrooms);
            } else {
                $query->where('ads.bedrooms_count', $bedrooms);
            }
        }

        if (isset($filters['bedrooms_min']) && $filters['bedrooms_min'] !== '' && $filters['bedrooms_min'] !== null) {
            $query->where('ads.bedrooms_count', '>=', (int) $filters['bedrooms_min']);
        }

        if (isset($filters['bedrooms_max']) && $filters['bedrooms_max'] !== '' && $filters['bedrooms_max'] !== null) {
            $query->where('ads.bedrooms_count', '<=', (int) $filters['bedrooms_max']);
        }

        if (! empty($filters['property_type'])) {
            if (is_array($filters['property_type'])) {
                $query->whereIn('ads.property_type', $filters['property_type']);
            } else {
                $query->where('ads.property_type', $filters['property_type']);
            }
        }

        if (! empty($filters['finishing_type'])) {
            if (is_array($filters['finishing_type'])) {
                $query->whereIn('ads.finishing_type', $filters['finishing_type']);
            } else {
                $query->where('ads.finishing_type', $filters['finishing_type']);
            }
        }

        if (array_key_exists('is_furnished', $filters) && $filters['is_furnished'] !== null && $filters['is_furnished'] !== '') {
            $isFurnished = filter_var($filters['is_furnished'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isFurnished !== null) {
                $query->where('ads.is_furnished', $isFurnished);
            }
        }

        if (! empty($filters['move_in_date'])) {
            $moveInDate = (string) $filters['move_in_date'];
            $query->where(static function (Builder $q) use ($moveInDate): void {
                $q->whereNull('ads.available_from')
                    ->orWhere('ads.available_from', '<=', $moveInDate);
            });
        }

        $durationMonths = ($filters['rental_duration_months'] ?? '') !== ''
            ? $filters['rental_duration_months']
            : ($filters['min_rental_months'] ?? null);
        if (! empty($durationMonths)) {
            $months = (int) $durationMonths;
            $query->where(static function (Builder $q) use ($months): void {
                $q->whereNull('ads.min_rental_months')
                    ->orWhere('ads.min_rental_months', '<=', $months);
            });
        }

        if ($this->isTruthyFilter($filters, 'pets_allowed')) {
            $query->where('ads.pets_allowed', true);
        }

        if ($this->isTruthyFilter($filters, 'has_parking')) {
            $query->where('ads.has_parking', true);
        }

        if ($this->isTruthyFilter($filters, 'direct_owner_only')) {
            $query->where(static function (Builder $q): void {
                $q->where('ads.ownership_verified', true)
                    ->orWhere('vendor_profiles.is_direct_owner_verified', true);
            });
        }

        if ($this->isTruthyFilter($filters, 'for_expats') || $this->isTruthyFilter($filters, 'is_for_expats')) {
            $query->where('ads.is_for_expats', true);
        }

        if ($this->isTruthyFilter($filters, 'for_students') || $this->isTruthyFilter($filters, 'is_for_students')) {
            $query->where('ads.is_for_students', true);
        }

        if ($this->isTruthyFilter($filters, 'b2b_ready') || $this->isTruthyFilter($filters, 'is_b2b_ready')) {
            $query->where('ads.is_b2b_ready', true);
        }

        if ($this->isTruthyFilter($filters, 'verified_only') || $this->isTruthyFilter($filters, 'is_verified_listing')) {
            $query->where('ads.is_verified_listing', true);
        }
    }

    public static function monthlyNormalizedPriceSql(): string
    {
        return "CASE ads.price_unit WHEN 'daily' THEN ads.price * 30 WHEN 'weekly' THEN ads.price * 4 WHEN 'yearly' THEN ads.price / 12.0 ELSE ads.price END";
    }

    protected function applySmartSorting(Builder $query, ?string $sort): void
    {
        $monthlyNormalizedPriceSql = self::monthlyNormalizedPriceSql();

        match ($sort) {
            'price_asc' => $query->orderByRaw("{$monthlyNormalizedPriceSql} ASC"),
            'price_desc' => $query->orderByRaw("{$monthlyNormalizedPriceSql} DESC"),
            'most_viewed' => $query->orderByDesc('ads.views_count'),
            default => $query->orderByDesc('ads.is_featured')->orderByDesc('ads.created_at'),
        };
    }

    protected function normalizeAdCardItem(object $item): object
    {
        $item->main_image = StorageUrlHelper::url($item->main_image ?? null);

        if (property_exists($item, 'user_avatar')) {
            $item->user_avatar = StorageUrlHelper::url($item->user_avatar ?? null);
        }

        foreach ([
            'is_featured',
            'is_furnished',
            'pets_allowed',
            'has_parking',
            'ownership_verified',
            'is_verified_listing',
            'is_direct_owner_verified',
            'vendor_is_verified',
            'is_b2b_ready',
            'is_for_expats',
            'is_for_students',
        ] as $booleanField) {
            if (property_exists($item, $booleanField)) {
                $item->{$booleanField} = (bool) $item->{$booleanField};
            }
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function isTruthyFilter(array $filters, string $key): bool
    {
        if (! array_key_exists($key, $filters) || $filters[$key] === null || $filters[$key] === '') {
            return false;
        }

        return filter_var($filters[$key], FILTER_VALIDATE_BOOLEAN);
    }

    protected function applyKeywordFilter(Builder $query, string $keyword): void
    {
        $trimmed = trim($keyword);
        if ($trimmed === '') {
            return;
        }

        $words = array_values(array_filter(
            preg_split('/\s+/u', $trimmed) ?: [],
            static fn (string $word): bool => mb_strlen($word) >= 2
        ));

        foreach ($words as $word) {
            $variants = $this->expandArabicWordVariants($word);
            $query->where(static function (Builder $wordQuery) use ($variants): void {
                foreach ($variants as $idx => $variant) {
                    $escaped = addcslashes($variant, '\\%_');
                    $method = $idx === 0 ? 'where' : 'orWhere';
                    $wordQuery->{$method}('ads.title', 'LIKE', "%{$escaped}%")
                        ->orWhere('ads.description', 'LIKE', "%{$escaped}%")
                        ->orWhere('categories.name', 'LIKE', "%{$escaped}%")
                        ->orWhere('marketplaces.name', 'LIKE', "%{$escaped}%")
                        ->orWhere('marketplaces.slug', 'LIKE', "%{$escaped}%")
                        ->orWhere('areas.name', 'LIKE', "%{$escaped}%")
                        ->orWhere('cities.name', 'LIKE', "%{$escaped}%");
                }
            });
        }
    }

    /**
     * @return array<int, string>
     */
    protected function expandArabicWordVariants(string $word): array
    {
        $normalized = preg_replace(['/[إأآ]/u', '/ى/u'], ['ا', 'ي'], $word) ?? $word;
        $bases = array_values(array_unique([$word, $normalized]));
        $variants = $bases;

        foreach ($bases as $base) {
            if (str_ends_with($base, 'ة')) {
                $variants[] = mb_substr($base, 0, -1).'ه';
            } elseif (str_ends_with($base, 'ه')) {
                $variants[] = mb_substr($base, 0, -1).'ة';
            }

            if (str_ends_with($base, 'ي')) {
                $variants[] = mb_substr($base, 0, -1).'ى';
            } elseif (str_ends_with($base, 'ى')) {
                $variants[] = mb_substr($base, 0, -1).'ي';
            }

            if (str_starts_with($base, 'ا')) {
                $tail = mb_substr($base, 1);
                $variants[] = 'أ'.$tail;
                $variants[] = 'إ'.$tail;
            } elseif (str_starts_with($base, 'أ') || str_starts_with($base, 'إ')) {
                $variants[] = 'ا'.mb_substr($base, 1);
            }
        }

        return array_values(array_unique($variants));
    }
}
