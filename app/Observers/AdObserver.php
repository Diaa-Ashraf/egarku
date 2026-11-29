<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Ad;
use App\Support\CacheVersion;

class AdObserver
{
    public function saved(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');
    }

    public function deleted(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');
    }

    public function restored(Ad $ad): void
    {
        CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');
    }
}
