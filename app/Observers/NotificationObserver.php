<?php

declare(strict_types=1);

namespace App\Observers;

use App\Support\CacheVersion;

class NotificationObserver
{
    public function saved(): void
    {
        CacheVersion::bump('admin_notifications');
    }

    public function deleted(): void
    {
        CacheVersion::bump('admin_notifications');
    }
}
