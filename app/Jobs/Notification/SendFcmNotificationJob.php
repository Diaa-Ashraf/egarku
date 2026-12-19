<?php

declare(strict_types=1);

namespace App\Jobs\Notification;

use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendFcmNotificationJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 180];

    public int $timeout = 45;

    public int $uniqueFor = 60;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $title,
        public readonly string $body,
        public readonly string $type,
        public readonly array $data = [],
        public readonly ?int $relatedId = null,
        public readonly ?int $notificationId = null,
    ) {}

    public function uniqueId(): string
    {
        if ($this->notificationId !== null) {
            return "fcm_notif_{$this->notificationId}";
        }

        return "fcm_{$this->userId}_".md5($this->type.$this->title.$this->body.($this->relatedId ?? ''));
    }

    public function handle(FcmService $fcmService): void
    {
        $fcmService->sendToUser(
            $this->userId,
            $this->title,
            $this->body,
            $this->type,
            $this->data,
            $this->relatedId
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendFcmNotificationJob failed', [
            'user_id' => $this->userId,
            'notification_id' => $this->notificationId,
            'type' => $this->type,
            'error' => $exception->getMessage(),
        ]);
    }
}
