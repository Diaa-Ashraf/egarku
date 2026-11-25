<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Banner;
use App\Support\CacheVersion;

class BannerObserver
{
    public function saved(Banner $banner): void
    {
        CacheVersion::bump('home', 'banners', 'marketplace');
    }

    public function deleted(Banner $banner): void
    {
        CacheVersion::bump('home', 'banners', 'marketplace');
    }
}
