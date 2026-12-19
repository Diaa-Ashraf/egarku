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
        $this->flushCaches($ad);
    }

    public function deleted(Ad $ad): void
    {
        $this->flushCaches($ad);
    }

    public function restored(Ad $ad): void
    {
        $this->flushCaches($ad);
    }

    private function flushCaches(Ad $ad): void
    {
        Cache::forget('admin_stats');
        $modules = ['home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard', 'admin_notifications'];
        if ($ad->user_id) {
            $modules[] = "dashboard_u{$ad->user_id}";
        }
        $originalOwnerId = $ad->getOriginal('user_id');
        if ($originalOwnerId && (int) $originalOwnerId !== (int) $ad->user_id) {
            $modules[] = "dashboard_u{$originalOwnerId}";
        }
        if ($ad->id) {
            $modules[] = "ad_stats_{$ad->id}";
        }
        CacheVersion::bump(...$modules);
    }
}
