<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Ad;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\Cache;

class AdObserver
{
    public function saved(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace');
        Cache::forget('home_featured_ads');
        Cache::forget('home_ads_by_marketplace');
    }

    public function deleted(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace');
        Cache::forget('home_featured_ads');
        Cache::forget('home_ads_by_marketplace');
    }

    public function restored(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace');
        Cache::forget('home_featured_ads');
        Cache::forget('home_ads_by_marketplace');
    }
}
