<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\UserNotification;
use App\Services\VendorDigestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWeeklyVendorDigestJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public int $timeout = 60;

    public function __construct(
        public int $userId
    ) {}

    public function uniqueId(): string
    {
        return 'weekly-digest-'.$this->userId.'-'.now()->format('Y-W');
    }

    public function handle(VendorDigestService $digestService): void
    {
        $digest = $digestService->buildWeeklyDigest($this->userId);

        $topAreaText = ! empty($digest['top_demand_areas'])
            ? ' | أعلى منطقة طلباً: '.$digest['top_demand_areas'][0]['city_name'].' - '.$digest['top_demand_areas'][0]['area_name']
            : '';

        UserNotification::send([
            'user_id' => $this->userId,
            'type' => 'weekly_digest',
            'title' => 'ملخصك الأسبوعي على إيجاركو',
            'body' => "آخر 7 أيام: {$digest['views_count']} مشاهدة، {$digest['total_clicks']} تواصل (واتساب/هاتف){$topAreaText}.",
            'data' => $digest,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendWeeklyVendorDigestJob failed', [
            'user_id' => $this->userId,
            'error' => $e->getMessage(),
        ]);
    }
}
