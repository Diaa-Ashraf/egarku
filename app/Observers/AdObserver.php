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
        $this->flushCaches();
    }

    public function deleted(Ad $ad): void
    {
        $this->flushCaches();
    }

    public function restored(Ad $ad): void
    {
        $this->flushCaches();
    }

    private function flushCaches(): void
    {
        Cache::forget('admin_stats');
        CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard', 'admin_notifications');
    }
}
