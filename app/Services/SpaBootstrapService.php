<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\HomeRepositoryInterface;
use App\Interfaces\LocationRepositoryInterface;
use App\Interfaces\Services\HomeServiceInterface;

class SpaBootstrapService
{
    public function __construct(
        private readonly HomeRepositoryInterface $homeRepository,
        private readonly FeatureFlagService $featureFlagService,
        private readonly LocationRepositoryInterface $locationRepository,
        private readonly HomeServiceInterface $homeService,
    ) {}

    /**
     * Build zero-overhead initial state for the SPA shell from versioned caches.
     *
     * @return array<string, mixed>
     */
    public function forRequest(bool $includeHome = false): array
    {
        return [
            'marketplaces' => $this->homeRepository->getMarketplaces(),
            'features' => $this->featureFlagService->allPublic(),
            'cities' => $this->locationRepository->getAllCities(),
            'site_settings' => $this->homeRepository->getSiteSettings(),
            'google_oauth_enabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            'home' => $includeHome ? $this->homeService->getHomeData(null) : null,
        ];
    }
}
