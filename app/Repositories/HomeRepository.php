<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\HomeRepositoryInterface;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Illuminate\Support\Facades\DB;

class HomeRepository implements HomeRepositoryInterface
{
    use AppliesSmartAdFilters;

    private ?object $cachedMarketplaces = null;

    // Active marketplaces — cached 24h + memoized per request
    public function getMarketplaces(): object
    {
        if ($this->cachedMarketplaces !== null) {
            return $this->cachedMarketplaces;
        }

        return $this->cachedMarketplaces = CacheVersion::remember('home', 'marketplaces', [], 86400, static function (): object {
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

    // Top banners — cached 30 min
    public function getTopBanners(?int $cityId): object
    {
        return $this->getBannersByPosition('homepage_top', $cityId);
    }

    // Mid banners — cached 30 min
    public function getMidBanners(?int $cityId): object
    {
        return $this->getBannersByPosition('homepage_mid', $cityId);
    }

    public function getFeaturedPartners(): object
    {
        return CacheVersion::remember('home', 'featured_partners', [], 1800, static function (): object {
            $partners = DB::table('featured_partners')
                ->leftJoin('vendor_profiles', 'featured_partners.vendor_profile_id', '=', 'vendor_profiles.id')
                ->leftJoin('users', 'vendor_profiles.user_id', '=', 'users.id')
                ->where('featured_partners.is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('featured_partners.expires_at')
                        ->orWhere('featured_partners.expires_at', '>', now());
                })
                ->select([
                    'featured_partners.id',
                    'featured_partners.name',
                    DB::raw("CASE 
                        WHEN featured_partners.logo IS NOT NULL AND featured_partners.logo != '' AND featured_partners.logo != 'default_partner.png' 
                        THEN featured_partners.logo 
                        ELSE users.avatar 
                    END as logo"),
                    'featured_partners.website',
                    'featured_partners.marketplace_id',
                ])
                ->orderBy('featured_partners.sort_order')
                ->limit(50)
                ->get();

            StorageUrlHelper::transformCollection($partners, 'logo');

            return $partners;
        });
    }

    // Featured ads grouped by marketplace (bounded to max 40 featured rows)
    public function getFeaturedAds(): object
    {
        return CacheVersion::remember('home', 'featured_ads', [], 600, function (): object {
            $marketplaces = collect($this->getMarketplaces())->map(static fn (object $m): object => clone $m);

            $ads = $this->baseAdCardQuery()
                ->where('ads.is_featured', true)
                ->where(function ($q): void {
                    $q->whereNull('ads.featured_until')
                        ->orWhere('ads.featured_until', '>', now());
                })
                ->orderByDesc('ads.created_at')
                ->limit(40)
                ->get()
                ->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

            $grouped = $ads->groupBy('marketplace_id');

            return $marketplaces->map(static function (object $marketplace) use ($grouped): object {
                $marketplace->ads = $grouped->get($marketplace->id, collect())->values();

                return $marketplace;
            })->filter(static fn (object $marketplace): bool => $marketplace->ads->isNotEmpty())->values();
        });
    }

    // Browse by category — max 4 ads per active marketplace bounded directly in SQL via ROW_NUMBER()
    public function getAdsByMarketplace(): object
    {
        return CacheVersion::remember('home', 'ads_by_marketplace', [], 600, function (): object {
            $marketplaces = collect($this->getMarketplaces())->map(static fn (object $m): object => clone $m);

            $rankedSub = $this->baseAdCardQuery()
                ->where('marketplaces.is_active', true)
                ->addSelect([
                    DB::raw('ROW_NUMBER() OVER (PARTITION BY ads.marketplace_id ORDER BY ads.is_featured DESC, ads.created_at DESC) as row_num'),
                ]);

            $ads = DB::query()
                ->fromSub($rankedSub, 'ranked')
                ->where('row_num', '<=', 4)
                ->select([
                    'id', 'title', 'share_slug', 'price', 'price_unit', 'marketplace_id', 'category_id',
                    'is_featured', 'bedrooms_count', 'bathrooms_count', 'area_sqm', 'property_type',
                    'finishing_type', 'is_furnished', 'is_for_expats', 'is_for_students',
                    'available_from', 'min_rental_months', 'pets_allowed', 'has_parking',
                    'ownership_verified', 'availability_status', 'is_b2b_ready', 'virtual_tour_url', 'created_at',
                    'area_id', 'area_name', 'city_id', 'city_name', 'vendor_name',
                    'vendor_is_verified', 'is_direct_owner_verified', 'user_name', 'user_avatar',
                    'main_image', 'category_name', 'category_slug', 'marketplace_name', 'marketplace_slug',
                ])
                ->orderByDesc('is_featured')
                ->orderByDesc('created_at')
                ->limit(48)
                ->get()
                ->transform(fn (object $item): object => $this->normalizeAdCardItem($item));

            $grouped = $ads->groupBy('marketplace_id');

            return $marketplaces->map(static function (object $marketplace) use ($grouped): object {
                $marketplace->ads = $grouped->get($marketplace->id, collect())->values();

                return $marketplace;
            })->filter(static fn (object $marketplace): bool => $marketplace->ads->isNotEmpty())->values();
        });
    }

    // Latest nearby ads — 12 ads
    public function getLatestNearbyAds(?int $cityId): object
    {
        return CacheVersion::remember('home', 'latest_nearby', ['city_id' => $cityId], 600, function () use ($cityId): object {
            $query = $this->baseAdCardQuery();

            if ($cityId) {
                $query->where('cities.id', $cityId);
            }

            return $query
                ->orderByDesc('ads.created_at')
                ->limit(12)
                ->get()
                ->transform(fn (object $item): object => $this->normalizeAdCardItem($item));
        });
    }

    public function getTopCities(): object
    {
        return CacheVersion::remember('home', 'top_cities', [], 1800, static function (): object {
            return DB::table('ads')
                ->join('areas', 'ads.area_id', '=', 'areas.id')
                ->join('cities', 'areas.city_id', '=', 'cities.id')
                ->where('ads.status', 'active')
                ->where(static function ($q): void {
                    $q->where('ads.availability_status', \App\Enums\AvailabilityStatus::Available->value)
                        ->orWhereNull('ads.availability_status');
                })
                ->whereNull('ads.deleted_at')
                ->select([
                    'cities.id',
                    'cities.name',
                    DB::raw('COUNT(ads.id) as ads_count'),
                ])
                ->groupBy('cities.id', 'cities.name')
                ->orderByDesc('ads_count')
                ->limit(6)
                ->get();
        });
    }

    /**
     * @return array<string, ?string>
     */
    public function getSiteSettings(): array
    {
        return CacheVersion::remember('settings', 'public_site', [], 3600, static function (): array {
            $keys = [
                'contact_phone',
                'site_phone',
                'whatsapp_number',
                'contact_email',
                'site_email',
                'address',
                'site_address',
                'site_tagline',
                'site_logo',
                'site_logo_dark',
                'site_favicon',
            ];
            $rows = DB::table('settings')
                ->whereIn('key', $keys)
                ->pluck('value', 'key');

            $pick = static function (string ...$candidates) use ($rows): ?string {
                foreach ($candidates as $candidate) {
                    $val = $rows->get($candidate);
                    if (is_string($val) && trim($val) !== '') {
                        return trim($val);
                    }
                }

                return null;
            };

            $siteLogoPath = $pick('site_logo');
            $siteLogoDarkPath = $pick('site_logo_dark', 'site_logo');
            $siteFaviconPath = $pick('site_favicon', 'site_logo');

            return [
                'site_phone' => $pick('contact_phone', 'site_phone'),
                'whatsapp_number' => $pick('whatsapp_number', 'contact_phone', 'site_phone'),
                'site_email' => $pick('contact_email', 'site_email'),
                'site_address' => $pick('address', 'site_address'),
                'site_tagline' => $pick('site_tagline'),
                'site_logo' => StorageUrlHelper::url($siteLogoPath) ?? '/images/logo.webp',
                'site_logo_dark' => StorageUrlHelper::url($siteLogoDarkPath) ?? '/images/logo.webp',
                'site_favicon' => StorageUrlHelper::url($siteFaviconPath) ?? '/images/logo.webp',
            ];
        });
    }

    private function getBannersByPosition(string $position, ?int $cityId): object
    {
        return CacheVersion::remember('banners', $position, ['city_id' => $cityId], 1800, static function () use ($position, $cityId): object {
            $banners = DB::table('banners')
                ->where('is_active', true)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->where('position', $position)
                ->where(function ($q) use ($cityId): void {
                    $q->whereNull('city_id')
                        ->orWhere('city_id', $cityId);
                })
                ->select(['id', 'image', 'link'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            StorageUrlHelper::transformCollection($banners, 'image');

            return $banners;
        });
    }
}
