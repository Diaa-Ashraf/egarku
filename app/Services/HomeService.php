<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\HomeRepositoryInterface;
use App\Interfaces\Services\HomeServiceInterface;
use App\Support\CacheVersion;

class HomeService implements HomeServiceInterface
{
    public function __construct(
        private HomeRepositoryInterface $homeRepository
    ) {}

    public function getHomeData(?int $cityId): array
    {
        return CacheVersion::remember(
            'home',
            'payload',
            ['city_id' => $cityId],
            900, // 15 دقيقة كاش موحد للصفحة الرئيسية
            function () use ($cityId): array {
                return [
                    'marketplaces' => $this->homeRepository->getMarketplaces(),
                    'top_banners' => $this->homeRepository->getTopBanners($cityId),
                    'mid_banners' => $this->homeRepository->getMidBanners($cityId),
                    'featured_ads' => $this->homeRepository->getFeaturedAds(),
                    'featured_partners' => $this->homeRepository->getFeaturedPartners(),
                    'ads_by_marketplace' => $this->homeRepository->getAdsByMarketplace(),
                    'latest_nearby_ads' => $this->homeRepository->getLatestNearbyAds($cityId),
                    'top_cities' => $this->homeRepository->getTopCities(),
                    'site_settings' => $this->homeRepository->getSiteSettings(),
                ];
            }
        );
    }
}
