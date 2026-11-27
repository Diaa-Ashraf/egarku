<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Ad;
use App\Models\UserNotification;
use App\Support\CacheVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckAdAvailabilityCommand extends Command
{
    protected $signature = 'ads:check-availability';

    protected $description = 'Prompt vendors periodically to confirm ad availability and auto-hide unconfirmed listings after 72h';

    public function handle(): int
    {
        $staleCutoff = now()->subDays(14);
        $hideCutoff = now()->subHours(72);

        $promptedCount = 0;
        $hiddenCount = 0;

        Ad::query()
            ->where('status', 'active')
            ->whereNull('availability_prompted_at')
            ->where(static function ($q) use ($staleCutoff): void {
                $q->where('last_availability_confirmed_at', '<=', $staleCutoff)
                    ->orWhere(static function ($sub) use ($staleCutoff): void {
                        $sub->whereNull('last_availability_confirmed_at')
                            ->where('created_at', '<=', $staleCutoff);
                    });
            })
            ->select(['id', 'user_id', 'title'])
            ->chunkById(100, function ($ads) use (&$promptedCount): void {
                $now = now();
                $ids = $ads->pluck('id')->all();

                DB::table('ads')
                    ->whereIn('id', $ids)
                    ->update([
                        'availability_prompted_at' => $now,
                        'updated_at' => $now,
                    ]);

                foreach ($ads as $ad) {
                    UserNotification::send([
                        'user_id' => $ad->user_id,
                        'type' => 'availability_check',
                        'title' => 'لسه متاح؟ تأكيد توفر إعلانك',
                        'body' => "هل إعلان \"{$ad->title}\" ما زال متاحاً؟ يرجى التأكيد من لوحة المعلن خلال 72 ساعة لتجنب إخفائه تلقائياً.",
                        'related_id' => $ad->id,
                        'related_type' => Ad::class,
                        'data' => ['ad_id' => $ad->id],
                    ]);
                    $promptedCount++;
                }
            });

        Ad::query()
            ->where('status', 'active')
            ->whereNotNull('availability_prompted_at')
            ->where('availability_prompted_at', '<=', $hideCutoff)
            ->where(static function ($q): void {
                $q->whereNull('last_availability_confirmed_at')
                    ->orWhereColumn('last_availability_confirmed_at', '<', 'availability_prompted_at');
            })
            ->select(['id', 'user_id', 'title'])
            ->chunkById(100, function ($ads) use (&$hiddenCount): void {
                $now = now();
                $ids = $ads->pluck('id')->all();

                DB::table('ads')
                    ->whereIn('id', $ids)
                    ->update([
                        'status' => 'expired',
                        'auto_hidden_at' => $now,
                        'updated_at' => $now,
                    ]);

                foreach ($ads as $ad) {
                    UserNotification::send([
                        'user_id' => $ad->user_id,
                        'type' => 'ad_auto_hidden',
                        'title' => 'تم إخفاء الإعلان مؤقتاً لعدم تأكيد التوفر',
                        'body' => "تم إيقاف ظهور إعلان \"{$ad->title}\" مؤقتاً بعد مرور 72 ساعة بدون تأكيد. يمكنك إعادة تفعيله بضغطة واحدة من لوحة المعلن.",
                        'related_id' => $ad->id,
                        'related_type' => Ad::class,
                        'data' => ['ad_id' => $ad->id],
                    ]);
                    $hiddenCount++;
                }
            });

        if ($hiddenCount > 0 || $promptedCount > 0) {
            CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');
        }

        $this->info("Prompted: {$promptedCount}, Auto-hidden: {$hiddenCount}");

        return self::SUCCESS;
    }
}
