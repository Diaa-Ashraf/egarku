<?php

namespace App\Repositories;

use App\Enums\AvailabilityStatus;
use App\Helpers\StorageUrlHelper;
use App\Interfaces\MarketplaceRepositoryInterface;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MarketplaceRepository implements MarketplaceRepositoryInterface
{
    use AppliesSmartAdFilters;

    // بيانات السوق — Cache يوم
    public function findBySlug(string $slug): ?object
    {
        return Cache::remember("marketplace_slug_{$slug}", now()->addDay(), function () use ($slug) {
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
        return Cache::remember("categories_marketplace_{$marketplaceId}", now()->addDay(), function () use ($marketplaceId) {
            $all = DB::table('categories')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'slug', 'icon', 'parent_id', 'sort_order'])
                ->orderBy('sort_order')
                ->get();

            StorageUrlHelper::transformCollection($all, 'icon');

            $parents = $all->whereNull('parent_id')->values();
            $children = $all->whereNotNull('parent_id')->groupBy('parent_id');

            return $parents->map(function ($parent) use ($children) {
                $parent->children = $children->get($parent->id, collect())->values();

                return $parent;
            });
        });
    }

    // الفيلدات الديناميكية — Cache يوم
    public function getFields(int $marketplaceId): object
    {
        return Cache::remember("marketplace_fields_{$marketplaceId}", now()->addDay(), function () use ($marketplaceId) {
            return DB::table('marketplace_fields')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'key', 'type', 'options', 'is_required', 'is_filterable'])
                ->orderBy('sort_order')
                ->get()
                ->map(function ($field) {
                    $field->options = $field->options ? json_decode($field->options) : null;

                    return $field;
                });
        });
    }

    // المميزات — Cache يوم
    public function getAmenities(int $marketplaceId): object
    {
        return Cache::remember("marketplace_amenities_{$marketplaceId}", now()->addDay(), function () use ($marketplaceId) {
            $amenities = DB::table('amenities')
                ->where('marketplace_id', $marketplaceId)
                ->select(['id', 'name', 'icon'])
                ->get();

            StorageUrlHelper::transformCollection($amenities, 'icon');

            return $amenities;
        });
    }

    // بانرات السوق — Cache 30 دقيقة
    public function getBanners(int $marketplaceId, string $position): object
    {
        return Cache::remember("banners_{$position}_{$marketplaceId}", now()->addMinutes(30), function () use ($marketplaceId, $position) {
            $banners = DB::table('banners')
                ->where(function ($q) use ($marketplaceId) {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id');
                })
                ->where('position', $position)
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->select(['id', 'image', 'link'])
                ->orderBy('created_at', 'desc')
                ->get();

            StorageUrlHelper::transformCollection($banners, 'image');

            return $banners;
        });
    }

    // بانر النص — أول بانر نشط في position = search_page
    public function getMiddleBanner(int $marketplaceId): ?object
    {
        return Cache::remember("banner_middle_{$marketplaceId}", now()->addMinutes(30), function () use ($marketplaceId) {
            $banner = DB::table('banners')
                ->where(function ($q) use ($marketplaceId) {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id');
                })
                ->where('position', 'search_page')
                ->where('is_active', true)
                ->where(function ($q) {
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
        return Cache::remember("featured_partners_{$marketplaceId}", now()->addMinutes(30), function () use ($marketplaceId) {
            $partners = DB::table('featured_partners')
                ->where(function ($q) use ($marketplaceId) {
                    $q->where('marketplace_id', $marketplaceId)
                        ->orWhereNull('marketplace_id'); // الشركاء اللي بيظهروا في كل الأسواق
                })
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->select(['id', 'name', 'logo', 'website', 'marketplace_id'])
                ->orderBy('sort_order')
                ->get();

            StorageUrlHelper::transformCollection($partners, 'logo');

            return $partners;
        });
    }

    // الإعلانات المميزة الخاصة بالسوق — 6 إعلانات
    public function getFeaturedAds(int $marketplaceId): object
    {
        return Cache::remember("featured_ads_marketplace_{$marketplaceId}", now()->addMinutes(10), function () use ($marketplaceId) {
            $ads = DB::table('ads')
                ->join('areas', 'ads.area_id', '=', 'areas.id')
                ->join('cities', 'areas.city_id', '=', 'cities.id')
                ->leftJoin('ad_images', function ($join) {
                    $join->on('ad_images.ad_id', '=', 'ads.id')
                        ->where('ad_images.is_main', true);
                })
                ->where('ads.marketplace_id', $marketplaceId)
                ->where('ads.status', 'active')
                ->where('ads.is_featured', true)
                ->where(function ($q) {
                    $q->whereNull('ads.featured_until')
                        ->orWhere('ads.featured_until', '>', now());
                })
                ->whereNull('ads.deleted_at')
                ->select([
                    'ads.id',
                    'ads.title',
                    'ads.price',
                    'ads.price_unit',
                    'ads.created_at',
                    'areas.name as area_name',
                    'cities.name as city_name',
                    'ad_images.path as main_image',
                ])
                ->orderByDesc('ads.created_at')
                ->limit(6)
                ->get();

            StorageUrlHelper::transformCollection($ads, 'main_image');

            return $ads;
        });
    }

    // الإعلانات مع الفلاتر — paginate 12
    public function getAds(int $marketplaceId, array $filters): object
    {
        $query = DB::table('ads')
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->leftJoin('vendor_profiles', 'vendor_profiles.id', '=', 'ads.vendor_profile_id')
            ->leftJoin('ad_images', function ($join) {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->where('ads.marketplace_id', $marketplaceId)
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
                'ads.is_for_expats',
                'ads.is_for_students',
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
                'areas.id as area_id',
                'areas.name as area_name',
                'cities.id as city_id',
                'cities.name as city_name',
                'vendor_profiles.is_direct_owner_verified as is_direct_owner_verified',
                'ad_images.path as main_image',
            ]);

        // ── فلاتر ──────────────────────────────────────────
        if (! empty($filters['city_id'])) {
            $query->where('cities.id', (int) $filters['city_id']);
        }

        $this->applySmartFilters($query, $filters);

        // فلاتر الفيلدات الديناميكية: fields[rooms]=3&fields[furnished]=yes
        if (! empty($filters['fields']) && is_array($filters['fields'])) {
            foreach ($filters['fields'] as $key => $value) {
                $query->whereExists(function ($q) use ($key, $value) {
                    $q->select(DB::raw(1))
                        ->from('ad_field_values')
                        ->join('marketplace_fields', 'marketplace_fields.id', '=', 'ad_field_values.field_id')
                        ->whereColumn('ad_field_values.ad_id', 'ads.id')
                        ->where('marketplace_fields.key', $key)
                        ->where('ad_field_values.value', $value);
                });
            }
        }

        // ── الترتيب ──────────────────────────────────────────
        $this->applySmartSorting($query, $filters['sort'] ?? 'latest');

        $result = $query->paginate(12); // ← 12 في الصفحة

        // تحويل صور الإعلانات والحقول المنطقية
        collect($result->items())->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

        return $result;
    }
}
