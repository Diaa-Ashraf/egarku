<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\Notification\SendFcmNotificationJob;
use App\Services\FcmService;
use App\Services\PushSubscriptionService;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Model;

class NotificationObserver
{
    public function created(Model $notification): void
    {
        $userId = (int) ($notification->getAttribute('user_id') ?? 0);
        if ($userId <= 0) {
            return;
        }

        if (! app(FcmService::class)->isConfigured()) {
            return;
        }

        // Skip enqueueing on shared hosting when the user has zero registered device tokens
        if (app(PushSubscriptionService::class)->getTokensForUser($userId) === []) {
            return;
        }

        $rawData = $notification->getAttribute('data');
        $relatedId = $notification->getAttribute('related_id');

        SendFcmNotificationJob::dispatch(
            userId: $userId,
            title: (string) ($notification->getAttribute('title') ?? ''),
            body: (string) ($notification->getAttribute('body') ?? ''),
            type: (string) ($notification->getAttribute('type') ?? ''),
            data: is_array($rawData) ? $rawData : [],
            relatedId: $relatedId !== null ? (int) $relatedId : null,
            notificationId: (int) $notification->getKey(),
        )->afterCommit();
    }

    public function saved(): void
    {
        CacheVersion::bump('admin_notifications');
    }

    public function deleted(): void
    {
        CacheVersion::bump('admin_notifications');
    }
}
