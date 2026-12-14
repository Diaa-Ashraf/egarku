<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\DashboardRepositoryInterface;
use App\Interfaces\Services\DashboardServiceInterface;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardService implements DashboardServiceInterface
{
    public function __construct(
        private DashboardRepositoryInterface $dashboardRepository
    ) {}

    // الرئيسية — إحصائيات + أحدث الأنشطة + الأكثر مشاهدة + الباقة
    public function getStats(int $userId): array
    {
        return CacheVersion::remember('dashboard', 'stats', ['user_id' => $userId], 300, function () use ($userId): array {
            $vendor = User::query()
                ->with('vendorProfile:id,user_id')
                ->select(['id'])
                ->find($userId)?->vendorProfile;
            $vendorId = $vendor?->id ?? 0;
            $stats = $this->dashboardRepository->getStats($userId, $vendorId);
            $subscription = $vendor ? $this->dashboardRepository->getSubscription($vendorId) : null;
            $plan = $subscription?->plan;

            return [
                'ads' => $stats['ads'],
                'usage' => $stats['usage'],
                'clicks' => $stats['clicks'] ?? [
                    'whatsapp_clicks' => 0,
                    'phone_clicks' => 0,
                    'inquiries_count' => 0,
                ],
                'subscription' => $subscription,
                'limits' => [
                    'ad_limit' => $plan?->ad_limit ?? 3,
                    'featured_limit' => $plan?->featured_limit ?? 0,
                    'has_banner' => $plan?->has_banner ?? false,
                    'has_analytics' => $plan?->has_analytics ?? false,
                    'matching_leads_limit' => $plan?->matching_leads_limit ?? 0,
                    'has_single_player_pro' => $plan?->has_single_player_pro ?? false,
                    'marketing_boost_credits' => $plan?->marketing_boost_credits ?? 0,
                    'includes_verified_badge' => $plan?->includes_verified_badge ?? false,
                    'includes_owner_badge' => $plan?->includes_owner_badge ?? false,
                ],
                'most_viewed_ad' => $this->dashboardRepository->getMostViewedAd($userId),
                'recent_activities' => $vendor ? $this->dashboardRepository->getRecentActivities($vendorId) : collect(),
                'response_report' => $this->dashboardRepository->getResponseReport($userId),
            ];
        });
    }

    // إعلاناتي
    public function getMyAds(int $userId): object
    {
        return $this->dashboardRepository->getMyAds($userId);
    }

    // باقتي + الاستخدام الشهري
    public function getSubscription(int $userId): array
    {
        $vendor = User::find($userId)->vendorProfile;

        $paymentChannels = [
            'vodafone_cash' => (string) Setting::get('vodafone_number', config('services.payment.vodafone_number') ?: ''),
            'instapay' => (string) Setting::get('instapay_number', config('services.payment.instapay_number') ?: ''),
            'manual_payment_note' => (string) Setting::get('manual_payment_note', 'يرجى إرفاق صورة إشعار التحويل لتأكيد الطلب وتفعيله فوراً'),
            'paymob_enabled' => filled(config('services.paymob.api_key')) && filled(config('services.paymob.integration_id')),
            'fawry_enabled' => filled(config('services.fawry.merchant_code')) && filled(config('services.fawry.secure_key')),
        ];

        if (! $vendor) {
            return [
                'subscription' => null,
                'pending_subscription' => null,
                'usage' => null,
                'payment_channels' => $paymentChannels,
            ];
        }

        $subscription = $this->dashboardRepository->getSubscription($vendor->id);

        $pendingSubscription = Transaction::query()
            ->leftJoin('plans', 'transactions.plan_id', '=', 'plans.id')
            ->where('transactions.vendor_profile_id', $vendor->id)
            ->where('transactions.type', 'subscription')
            ->where('transactions.status', 'pending')
            ->select([
                'transactions.id',
                'transactions.plan_id',
                'transactions.amount',
                'transactions.method',
                'transactions.reference',
                'transactions.created_at',
                'plans.name as plan_name',
            ])
            ->latest('transactions.created_at')
            ->first();

        $usage = DB::table('vendor_usages')
            ->where('vendor_profile_id', $vendor->id)
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->select(['ads_count', 'featured_count'])
            ->first();

        return [
            'subscription' => $subscription,
            'pending_subscription' => $pendingSubscription,
            'usage' => $usage,
            'payment_channels' => $paymentChannels,
        ];
    }

    // سجل المدفوعات
    public function getTransactions(int $userId): object
    {
        $vendor = User::find($userId)->vendorProfile;

        if (! $vendor) {
            return new LengthAwarePaginator([], 0, 20);
        }

        return $this->dashboardRepository->getTransactions($vendor->id);
    }

    // التفاعل — طلبات التواصل
    // بنمرر الـ userId مباشرة عشان يجيب تواصل كل إعلاناتي
    // سواء كنت معلن أو مستخدم عادي
    public function getInteractions(int $userId): object
    {
        $vendor = User::find($userId)->vendorProfile;

        return $this->dashboardRepository->getInteractions(
            vendorId: $vendor?->id ?? 0,
            userId: $userId
        );
    }

    public function getCrmLeads(int $userId, array $filters = []): array
    {
        return $this->dashboardRepository->getCrmLeads($userId, $filters);
    }

    public function updateCrmLead(int $userId, int $leadId, array $data): object
    {
        $updated = $this->dashboardRepository->updateCrmLead($userId, $leadId, $data);

        if (! $updated) {
            throw new ModelNotFoundException('طلب العميل غير موجود');
        }

        return $updated;
    }

    // الإحصائيات التفصيلية
    public function getAnalytics(int $userId): array
    {
        return CacheVersion::remember(
            'dashboard',
            'analytics',
            ['user_id' => $userId],
            600,
            fn (): array => $this->dashboardRepository->getAnalytics($userId)
        );
    }

    // تقييماتي
    public function getMyReviews(int $userId): object
    {
        $vendor = User::find($userId)->vendorProfile;

        if (! $vendor) {
            return new LengthAwarePaginator([], 0, 15);
        }

        return $this->dashboardRepository->getMyReviews($vendor->id);
    }
}
