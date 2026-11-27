<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\VendorProfile;
use App\Repositories\DashboardRepository;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\DB;

class VendorDigestService
{
    public function __construct(
        private UsageEventService $usageEventService,
        private DashboardRepository $dashboardRepository,
    ) {}

    /**
     * Build cached 7-day performance & market demand digest for a vendor user.
     *
     * @return array<string, mixed>
     */
    public function buildWeeklyDigest(int $userId): array
    {
        return CacheVersion::remember(
            'dashboard',
            'weekly_digest',
            ['user_id' => $userId],
            900,
            function () use ($userId): array {
                $sinceDate = now()->subDays(7)->toDateString();

                $vendor = VendorProfile::query()
                    ->where('user_id', $userId)
                    ->select(['id', 'marketplace_id', 'display_name', 'avg_response_minutes', 'response_rate'])
                    ->first();

                $totals = DB::table('ad_daily_stats')
                    ->join('ads', 'ad_daily_stats.ad_id', '=', 'ads.id')
                    ->where('ads.user_id', $userId)
                    ->whereNull('ads.deleted_at')
                    ->where('ad_daily_stats.stat_date', '>=', $sinceDate)
                    ->selectRaw('
                        COALESCE(SUM(ad_daily_stats.views_count), 0) as views_count,
                        COALESCE(SUM(ad_daily_stats.whatsapp_clicks), 0) as whatsapp_clicks,
                        COALESCE(SUM(ad_daily_stats.phone_clicks), 0) as phone_clicks,
                        COALESCE(SUM(ad_daily_stats.inquiries_count), 0) as inquiries_count
                    ')
                    ->first();

                $adsNeedingConfirmation = (int) DB::table('ads')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->whereIn('status', ['active', 'expired'])
                    ->where(static function ($q): void {
                        $q->whereNotNull('availability_prompted_at')
                            ->orWhereNotNull('auto_hidden_at');
                    })
                    ->count();

                $responseReport = $this->dashboardRepository->getResponseReport($userId);
                $topDemandAreas = $this->usageEventService->topDemandAreas($vendor?->marketplace_id, 7, 3);

                $views = (int) ($totals?->views_count ?? 0);
                $whatsapp = (int) ($totals?->whatsapp_clicks ?? 0);
                $phone = (int) ($totals?->phone_clicks ?? 0);
                $inquiries = (int) ($totals?->inquiries_count ?? 0);

                $tip = 'حدّث صور وأسعار وحداتك باستمرار لضمان ظهورها في النتائج الأولى.';
                if ($adsNeedingConfirmation > 0) {
                    $tip = "لديك {$adsNeedingConfirmation} إعلان بانتظار تأكيد التوفر — أكّدها الآن حتى لا يتم إخفاؤها تلقائياً.";
                } elseif ($responseReport['delayed_unanswered_count'] > 0) {
                    $tip = "ردّ سريعاً على {$responseReport['delayed_unanswered_count']} عملاء متأخرين لتحسين درجة سرعة الرد.";
                } elseif (! empty($topDemandAreas)) {
                    $topArea = $topDemandAreas[0];
                    $tip = "أعلى طلب هذا الأسبوع في {$topArea['city_name']} - {$topArea['area_name']} ({$topArea['demand_score']} تفاعل).";
                }

                return [
                    'period_days' => 7,
                    'views_count' => $views,
                    'whatsapp_clicks' => $whatsapp,
                    'phone_clicks' => $phone,
                    'inquiries_count' => $inquiries,
                    'total_clicks' => $whatsapp + $phone + $inquiries,
                    'ads_needing_confirmation' => $adsNeedingConfirmation,
                    'delayed_unanswered_leads' => $responseReport['delayed_unanswered_count'],
                    'response_rate' => $responseReport['response_rate'],
                    'top_demand_areas' => $topDemandAreas,
                    'recommendation' => $tip,
                ];
            }
        );
    }
}
