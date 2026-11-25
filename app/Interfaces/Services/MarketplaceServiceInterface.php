<?php

declare(strict_types=1);

namespace App\Interfaces\Services;

interface MarketplaceServiceInterface
{
    public function getActiveMarketplaces(): object;

    public function getMarketplacePage(string $slug, array $filters = []): array;

    public function getAds(string $slug, array $filters): object;
}
