<?php

declare(strict_types=1);

namespace App\Interfaces;

interface HomeRepositoryInterface
{
    public function getMarketplaces(): object;

    public function getTopBanners(?int $cityId): object;

    public function getMidBanners(?int $cityId): object;

    public function getFeaturedPartners(): object;

    public function getFeaturedAds(): object;

    public function getAdsByMarketplace(): object; // تسوق حسب الفئة — 4 إعلانات من كل سوق

    public function getLatestNearbyAds(?int $cityId): object; // أحدث الإعلانات في أقرب المناطق

    public function getTopCities(): object;

    /**
     * @return array<string, ?string>
     */
    public function getSiteSettings(): array;
}
