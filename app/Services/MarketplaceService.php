<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\MarketplaceRepositoryInterface;
use App\Interfaces\Services\MarketplaceServiceInterface;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class MarketplaceService implements MarketplaceServiceInterface
{
    public function __construct(
        private MarketplaceRepositoryInterface $marketplaceRepository
    ) {}

    public function getActiveMarketplaces(): object
    {
        return $this->marketplaceRepository->getActiveMarketplaces();
    }

    // صفحة السوق — كل البيانات الثابتة + البانرات + المميزون + الإعلانات المميزة + الإعلانات العادية (12 إعلان)
    public function getMarketplacePage(string $slug, array $filters = []): array
    {
        $marketplace = $this->marketplaceRepository->findBySlug($slug);

        if (! $marketplace) {
            throw new ModelNotFoundException('السوق غير موجود');
        }

        // لو بدون فلاتر (التحميل الأولي)، بنكيش الصفحة كاملة
        if (empty($filters)) {
            return CacheVersion::remember(
                'marketplace',
                'page',
                ['slug' => $slug],
                900,
                fn (): array => $this->buildMarketplacePageData($marketplace, [])
            );
        }

        return $this->buildMarketplacePageData($marketplace, $filters);
    }

    private function buildMarketplacePageData(object $marketplace, array $filters): array
    {
        $meta = CacheVersion::remember(
            'marketplace',
            'meta',
            ['slug' => $marketplace->slug],
            1800,
            fn (): array => [
                'marketplace' => $marketplace,
                'categories' => $this->marketplaceRepository->getCategories($marketplace->id),
                'fields' => $this->marketplaceRepository->getFields($marketplace->id),
                'amenities' => $this->marketplaceRepository->getAmenities($marketplace->id),
                'top_banners' => $this->marketplaceRepository->getBanners($marketplace->id, 'homepage_top'),
                'middle_banner' => $this->marketplaceRepository->getMiddleBanner($marketplace->id),
                'sidebar_banners' => $this->marketplaceRepository->getBanners($marketplace->id, 'sidebar'),
                'featured_partners' => $this->marketplaceRepository->getFeaturedPartners($marketplace->id),
                'featured_ads' => $this->marketplaceRepository->getFeaturedAds($marketplace->id),
            ]
        );

        $ads = $this->marketplaceRepository->getAds($marketplace->id, $filters);

        return array_merge($meta, [
            'ads' => $ads->items(),
            'meta' => [
                'total' => $ads->total(),
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
            ],
        ]);
    }

    // الإعلانات مع الفلاتر
    public function getAds(string $slug, array $filters): object
    {
        $marketplace = $this->marketplaceRepository->findBySlug($slug);

        if (! $marketplace) {
            throw new ModelNotFoundException('السوق غير موجود');
        }

        return $this->marketplaceRepository->getAds($marketplace->id, $filters);
    }
}
