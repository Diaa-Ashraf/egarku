<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\MarketplaceRepositoryInterface;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Support\Facades\DB;

class MarketplaceRepository implements MarketplaceRepositoryInterface
{
    use AppliesSmartAdFilters;

    public function getActiveMarketplaces(): object
    {
        return CacheVersion::remember('marketplace', 'active_list', [], 86400, static function (): object {
            $marketplaces = DB::table('marketplaces')
                ->where('is_active', true)
                ->select(['id', 'name', 'slug', 'icon', 'image'])
                ->orderBy('sort_order')
                ->limit(50)
                ->get();

            StorageUrlHelper::transformCollection($marketplaces, 'icon');
            StorageUrlHelper::transformCollection($marketplaces, 'image');

            return $marketplaces;
        });
    }

    // بيانات السوق — Cache يوم
    public function findBySlug(string $slug): ?object
    {
        return CacheVersion::remember('marketplace', 'by_slug', ['slug' => $slug], 86400, static function () use ($slug): ?object {
            $marketplace = DB::table('marketplaces')
                ->where('slug', $slug)
                ->where('is_active', true)
                ->select(['id', 'name', 'slug', 'icon', 'image'])
                ->first();

            if ($marketplace) {
                StorageUrlHelper::transformField($marketplace, 'icon');
                StorageUrlHelper::transformField($marketplace, 'image');
            }

            return $marketplace;
        });
    }

    // الكاتيجوريز — Cache يوم
    public function getCategories(int $marketplaceId): object
    {
        return CacheVersion::remember('marketplace', 'categories', ['marketplace_id' => $marketplaceId], 86400, static function () use ($marketplaceId): object {
            $all = DB::table('categories')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'slug', 'icon', 'parent_id', 'sort_order'])
                ->orderBy('sort_order')
                ->limit(100)
                ->get();

            StorageUrlHelper::transformCollection($all, 'icon');

            $parents = $all->whereNull('parent_id')->values();
            $children = $all->whereNotNull('parent_id')->groupBy('parent_id');

            return $parents->map(static function (object $parent) use ($children): object {
                $parent->children = $children->get($parent->id, collect())->values();

                return $parent;
            });
        });
    }

    // الفيلدات الديناميكية — Cache يوم
    public function getFields(int $marketplaceId): object
    {
        return CacheVersion::remember('marketplace', 'fields', ['marketplace_id' => $marketplaceId], 86400, static function () use ($marketplaceId): object {
            return DB::table('marketplace_fields')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'key', 'type', 'options', 'is_required', 'is_filterable'])
                ->orderBy('sort_order')
                ->limit(50)
                ->get()
                ->map(static function (object $field): object {
                    $field->options = $field->options ? json_decode($field->options) : null;

                    return $field;
                });
        });
    }

    // المميزات — Cache يوم
    public function getAmenities(int $marketplaceId): object
    {
        return CacheVersion::remember('marketplace', 'amenities', ['marketplace_id' => $marketplaceId], 86400, static function () use ($marketplaceId): object {
            $amenities = DB::table('amenities')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'icon'])
                ->limit(100)
                ->get();

            StorageUrlHelper::transformCollection($amenities, 'icon');

            return $amenities;
        });
    }

    // بانرات السوق — Cache 30 دقيقة
    public function getBanners(int $marketplaceId, string $position): object
    {
        return CacheVersion::remember('marketplace', 'banners', ['marketplace_id' => $marketplaceId, 'position' => $position], 1800, static function () use ($marketplaceId, $position): object {
            $banners = DB::table('banners')
                ->where(function ($q) use ($marketplaceId): void {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id');
                })
                ->where('position', $position)
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->select(['id', 'image', 'link'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            StorageUrlHelper::transformCollection($banners, 'image');

            return $banners;
        });
    }

    // بانر النص — أول بانر نشط في position = search_page
    public function getMiddleBanner(int $marketplaceId): ?object
    {
        return CacheVersion::remember('marketplace', 'banner_middle', ['marketplace_id' => $marketplaceId], 1800, static function () use ($marketplaceId): ?object {
            $banner = DB::table('banners')
                ->where(function ($q) use ($marketplaceId): void {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id');
                })
                ->where('position', 'search_page')
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->select(['id', 'image', 'link'])
                ->orderBy('created_at', 'desc')
                ->first();

            if ($banner) {
                StorageUrlHelper::transformField($banner, 'image');
            }

            return $banner;
        });
    }

    // الشركاء المميزون الخاصين بالسوق — Cache 30 دقيقة
    public function getFeaturedPartners(int $marketplaceId): object
    {
        return CacheVersion::remember('marketplace', 'partners', ['marketplace_id' => $marketplaceId], 1800, static function () use ($marketplaceId): object {
            $partners = DB::table('featured_partners')
                ->where(function ($q) use ($marketplaceId): void {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id');
                })
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->select(['id', 'name', 'logo', 'website', 'marketplace_id'])
                ->orderBy('sort_order')
                ->limit(50)
                ->get();

            StorageUrlHelper::transformCollection($partners, 'logo');

            return $partners;
        });
    }

    // الإعلانات المميزة الخاصة بالسوق — 6 إعلانات
    public function getFeaturedAds(int $marketplaceId): object
    {
        return CacheVersion::remember('marketplace', 'featured_ads', ['marketplace_id' => $marketplaceId], 600, function () use ($marketplaceId): object {
            return $this->baseAdCardQuery()
                ->where('ads.marketplace_id', $marketplaceId)
                ->where('ads.is_featured', true)
                ->where(function ($q): void {
                    $q->whereNull('ads.featured_until')
                        ->orWhere('ads.featured_until', '>', now());
                })
                ->orderByDesc('ads.created_at')
                ->limit(6)
                ->get()
                ->transform(fn (object $item): object => $this->normalizeAdCardItem($item));
        });
    }

    // الإعلانات مع الفلاتر — paginate 12
    public function getAds(int $marketplaceId, array $filters): object
    {
        $query = $this->baseAdCardQuery()
            ->where('ads.marketplace_id', $marketplaceId);

        if (! empty($filters['city_id'])) {
            $query->where('cities.id', (int) $filters['city_id']);
        }

        if (! empty($filters['q'])) {
            $this->applyKeywordFilter($query, (string) $filters['q']);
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

        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $result = $query->paginate(12);

        collect($result->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $result;
    }
}
