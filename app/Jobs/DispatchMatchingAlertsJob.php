<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AvailabilityStatus;
use App\Models\Ad;
use App\Models\MatchAlertLog;
use App\Models\TenantMatchProfile;
use App\Models\UserNotification;
use App\Services\MatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DispatchMatchingAlertsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 180];

    public int $timeout = 120;

    public function __construct(
        public int $adId
    ) {}

    public function handle(MatchingService $matchingService): void
    {
        $ad = Ad::query()
            ->with([
                'area:id,name,city_id',
                'area.city:id,name',
                'vendorProfile:id,is_direct_owner_verified',
            ])
            ->find($this->adId);

        if (! $ad || $ad->status !== 'active') {
            return;
        }

        $isAvailable = $ad->availability_status === AvailabilityStatus::Available
            || $ad->availability_status === AvailabilityStatus::Available->value;

        if (! $isAvailable) {
            return;
        }

        $isDirectOwner = (bool) ($ad->ownership_verified || $ad->vendorProfile?->is_direct_owner_verified);
        $cityId = $ad->area?->city_id;

        TenantMatchProfile::query()
            ->active()
            ->where('notify_instant', true)
            ->where('user_id', '!=', $ad->user_id)
            ->when($ad->marketplace_id, static function ($q) use ($ad): void {
                $q->where(static function ($sub) use ($ad): void {
                    $sub->whereNull('marketplace_id')->orWhere('marketplace_id', $ad->marketplace_id);
                });
            })
            ->when($cityId, static function ($q) use ($cityId): void {
                $q->where(static function ($sub) use ($cityId): void {
                    $sub->whereNull('city_id')->orWhere('city_id', $cityId);
                });
            })
            ->chunkById(200, function ($profiles) use ($ad, $isDirectOwner, $matchingService): void {
                foreach ($profiles as $profile) {
                    if ($profile->direct_owner_only && ! $isDirectOwner) {
                        continue;
                    }
                    if ($profile->is_for_students && ! $ad->is_for_students) {
                        continue;
                    }
                    if ($profile->is_for_expats && ! $ad->is_for_expats) {
                        continue;
                    }

                    $result = $matchingService->scoreAdAgainstProfile($ad, $profile);
                    if ($result['score'] < $profile->min_match_score) {
                        continue;
                    }

                    $alreadySent = MatchAlertLog::query()
                        ->where('match_profile_id', $profile->id)
                        ->where('ad_id', $ad->id)
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    DB::transaction(static function () use ($profile, $ad, $result): void {
                        MatchAlertLog::create([
                            'match_profile_id' => $profile->id,
                            'ad_id' => $ad->id,
                            'match_score' => $result['score'],
                            'notified_at' => now(),
                        ]);

                        $profile->update(['last_notified_at' => now()]);

                        $areaLabel = $ad->area?->name ?? '';
                        $cityLabel = $ad->area?->city?->name ?? '';
                        $locationText = trim($cityLabel.($cityLabel && $areaLabel ? ' - ' : '').$areaLabel);

                        UserNotification::send([
                            'user_id' => $profile->user_id,
                            'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
                            'title' => "عقار مطابق لطلبك بنسبة {$result['score']}%",
                            'body' => "{$ad->title}".($locationText !== '' ? " ({$locationText})" : '')." بسعر {$ad->price} ج.م",
                            'related_id' => $ad->id,
                            'related_type' => Ad::class,
                        ]);
                    });
                }
            });
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('DispatchMatchingAlertsJob failed', [
            'ad_id' => $this->adId,
            'error' => $exception->getMessage(),
        ]);
    }
}
