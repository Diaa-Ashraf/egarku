<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\DashboardRepositoryInterface;
use App\Models\VendorSubscription;
use App\Support\CacheVersion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardRepository implements DashboardRepositoryInterface
{
    // إحصائيات رئيسية — query واحدة بـ selectRaw
    public function getStats(int $userId, int $vendorId): array
    {
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $nowStr = now()->toDateTimeString();

        $adStats = DB::table('ads')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->selectRaw(
                "COUNT(*) as total,
                 SUM(CASE WHEN status = 'active'   THEN 1 ELSE 0 END) as active,
                 SUM(CASE WHEN status = 'pending'  THEN 1 ELSE 0 END) as pending,
                 SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                 SUM(CASE WHEN status = 'expired'  THEN 1 ELSE 0 END) as expired,
                 COALESCE(SUM(views_count), 0)    as total_views,
                 COALESCE(SUM(contacts_count), 0) as total_contacts,
                 COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as ads_count,
                 COALESCE(SUM(CASE WHEN is_featured = 1 AND status = 'active' AND (featured_until IS NULL OR featured_until > ?) THEN 1 ELSE 0 END), 0) as featured_count",
                [$monthStart, $nowStr]
            )
            ->first();

        $usage = (object) [
            'ads_count' => (int) ($adStats?->ads_count ?? 0),
            'featured_count' => (int) ($adStats?->featured_count ?? 0),
        ];

        $clickStats = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->selectRaw("
                SUM(CASE WHEN contact_logs.contact_type = 'whatsapp' THEN 1 ELSE 0 END) as whatsapp_clicks,
                SUM(CASE WHEN contact_logs.contact_type = 'phone'    THEN 1 ELSE 0 END) as phone_clicks,
                SUM(CASE WHEN contact_logs.contact_type = 'inquiry'  THEN 1 ELSE 0 END) as inquiries_count
            ")
            ->first();

        return [
            'ads' => $adStats,
            'usage' => $usage,
            'clicks' => [
                'whatsapp_clicks' => (int) ($clickStats?->whatsapp_clicks ?? 0),
                'phone_clicks' => (int) ($clickStats?->phone_clicks ?? 0),
                'inquiries_count' => (int) ($clickStats?->inquiries_count ?? 0),
            ],
        ];
    }

    public function getUsageStats(int $userId): object
    {
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $nowStr = now()->toDateTimeString();

        $usage = DB::table('ads')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) as ads_count,
                 COALESCE(SUM(CASE WHEN is_featured = 1 AND status = 'active' AND (featured_until IS NULL OR featured_until > ?) THEN 1 ELSE 0 END), 0) as featured_count",
                [$monthStart, $nowStr]
            )
            ->first();

        return (object) [
            'ads_count' => (int) ($usage?->ads_count ?? 0),
            'featured_count' => (int) ($usage?->featured_count ?? 0),
        ];
    }

    // إعلاناتي — JOIN بدل eager loading
    public function getMyAds(int $userId): object
    {
        $clickStatsSub = DB::table('contact_logs')
            ->selectRaw('
                ad_id,
                SUM(CASE WHEN contact_type = "whatsapp" THEN 1 ELSE 0 END) as whatsapp_clicks,
                SUM(CASE WHEN contact_type = "phone"    THEN 1 ELSE 0 END) as phone_clicks
            ')
            ->groupBy('ad_id');

        $result = DB::table('ads')
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->join('categories', 'ads.category_id', '=', 'categories.id')
            ->leftJoin('ad_images', function ($join) {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->leftJoinSub($clickStatsSub, 'click_stats', function ($join) {
                $join->on('click_stats.ad_id', '=', 'ads.id');
            })
            ->leftJoin('room_listings', 'room_listings.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select([
                'ads.id',
                'ads.title',
                'ads.description',
                'ads.price',
                'ads.price_unit',
                'ads.property_type',
                'ads.finishing_type',
                'ads.bedrooms_count',
                'ads.bathrooms_count',
                'ads.area_sqm',
                'ads.is_furnished',
                'ads.is_for_students',
                'ads.is_for_expats',
                'ads.is_b2b_ready',
                'ads.is_verified_listing',
                'ads.virtual_tour_url',
                'ads.availability_status',
                'ads.availability_updated_at',
                'ads.last_availability_confirmed_at',
                'ads.availability_prompted_at',
                'ads.auto_hidden_at',
                'ads.status',
                'ads.rejection_reason',
                'ads.is_featured',
                'ads.featured_until',
                'ads.views_count',
                'ads.contacts_count',
                'ads.expires_at',
                'ads.created_at',
                'ads.updated_at',
                'areas.name as area_name',
                'cities.name as city_name',
                'categories.name as category_name',
                'ad_images.path as main_image',
                DB::raw('CASE WHEN room_listings.id IS NOT NULL AND room_listings.is_active = 1 THEN 1 ELSE 0 END as is_room_rental'),
                'room_listings.room_type as room_type',
                'room_listings.bed_count as bed_count',
                'room_listings.monthly_rent as room_monthly_rent',
                'room_listings.gender_preference as gender_preference',
                'room_listings.utilities_included as utilities_included',
                DB::raw('COALESCE(click_stats.whatsapp_clicks, 0) as whatsapp_clicks'),
                DB::raw('COALESCE(click_stats.phone_clicks, 0) as phone_clicks'),
            ])
            ->orderByDesc('ads.created_at')
            ->paginate(15);

        // تحويل صور الإعلانات
        collect($result->items())->transform(function ($item) {
            $item->main_image = StorageUrlHelper::url($item->main_image);

            return $item;
        });

        return $result;
    }

    // باقتي الحالية
    public function getSubscription(int $vendorId): ?object
    {
        return VendorSubscription::where('vendor_profile_id', $vendorId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->with('plan:id,name,ad_limit,featured_limit,has_banner,has_analytics,has_support,duration_days,price')
            ->select(['id', 'vendor_profile_id', 'plan_id', 'starts_at', 'expires_at', 'status'])
            ->latest()
            ->first();
    }

    // سجل المدفوعات — JOIN بدل eager loading
    public function getTransactions(int $vendorId): object
    {
        return DB::table('transactions')
            ->leftJoin('plans', 'transactions.plan_id', '=', 'plans.id')
            ->where('transactions.vendor_profile_id', $vendorId)
            ->select([
                'transactions.id',
                'transactions.amount',
                'transactions.type',
                'transactions.method',
                'transactions.status',
                'transactions.reference',
                'transactions.created_at',
                'plans.name as plan_name',
            ])
            ->orderByDesc('transactions.created_at')
            ->paginate(20);
    }

    // التفاعل — طلبات التواصل على إعلاناتي
    // بنجيب بـ user_id مش vendor_profile_id
    // عشان الإعلانات ممكن تكون بدون vendor_profile_id
    public function getInteractions(int $vendorId, int $userId): object
    {
        $result = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->leftJoin('users', 'contact_logs.user_id', '=', 'users.id')
            ->where('ads.user_id', $userId)          // ← التغيير هنا
            ->whereNull('ads.deleted_at')
            ->select([
                'contact_logs.id',
                'contact_logs.user_id',
                'contact_logs.contact_type',
                'contact_logs.message',
                'contact_logs.wants_whatsapp_reply',
                'contact_logs.created_at',
                'ads.id as ad_id',
                'ads.title as ad_title',
                'users.name as user_name',
                'users.avatar as user_avatar',
                'users.phone as user_phone',
                'users.email as user_email',
            ])
            ->orderByDesc('contact_logs.created_at')
            ->paginate(20);

        // تحويل صور الأفاتار
        collect($result->items())->transform(function ($item) {
            $item->user_avatar = StorageUrlHelper::url($item->user_avatar);

            return $item;
        });

        return $result;
    }

    // عملاء CRM للمعلن مع ملخص المراحل والفلترة
    public function getCrmLeads(int $userId, array $filters = []): array
    {
        $summaryRows = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->selectRaw('contact_logs.lead_status, COUNT(*) as total')
            ->groupBy('contact_logs.lead_status')
            ->pluck('total', 'lead_status')
            ->all();

        $summary = [
            'all' => array_sum($summaryRows),
            'new' => (int) ($summaryRows['new'] ?? 0),
            'contacted' => (int) ($summaryRows['contacted'] ?? 0),
            'viewing_scheduled' => (int) ($summaryRows['viewing_scheduled'] ?? 0),
            'negotiating' => (int) ($summaryRows['negotiating'] ?? 0),
            'closed_won' => (int) ($summaryRows['closed_won'] ?? 0),
            'closed_lost' => (int) ($summaryRows['closed_lost'] ?? 0),
        ];

        $query = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->leftJoin('users', 'contact_logs.user_id', '=', 'users.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select([
                'contact_logs.id',
                'contact_logs.user_id',
                'contact_logs.contact_type',
                'contact_logs.message',
                'contact_logs.wants_whatsapp_reply',
                'contact_logs.lead_status',
                'contact_logs.vendor_notes',
                'contact_logs.next_follow_up_at',
                'contact_logs.created_at',
                'ads.id as ad_id',
                'ads.title as ad_title',
                'ads.price as ad_price',
                'users.name as user_name',
                'users.avatar as user_avatar',
                'users.phone as user_phone',
                'users.email as user_email',
            ]);

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('contact_logs.lead_status', (string) $filters['status']);
        }

        if (! empty($filters['ad_id'])) {
            $query->where('ads.id', (int) $filters['ad_id']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(static function ($sub) use ($term): void {
                $sub->where('users.name', 'like', $term)
                    ->orWhere('users.phone', 'like', $term)
                    ->orWhere('ads.title', 'like', $term)
                    ->orWhere('contact_logs.message', 'like', $term);
            });
        }

        $leads = $query->orderByDesc('contact_logs.created_at')->paginate(15);

        collect($leads->items())->transform(static function (object $item): object {
            $item->user_avatar = StorageUrlHelper::url($item->user_avatar);

            return $item;
        });

        return [
            'leads' => $leads,
            'summary' => $summary,
            'response_report' => $this->getResponseReport($userId),
        ];
    }

    public function updateCrmLead(int $userId, int $leadId, array $data): ?object
    {
        $existing = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('contact_logs.id', $leadId)
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select(['contact_logs.id', 'contact_logs.first_responded_at'])
            ->first();

        if (! $existing) {
            return null;
        }

        $payload = [
            'lead_status' => $data['lead_status'],
            'updated_at' => now(),
        ];

        if ($existing->first_responded_at === null && $data['lead_status'] !== 'new') {
            $payload['first_responded_at'] = now();
        }

        if (array_key_exists('vendor_notes', $data)) {
            $payload['vendor_notes'] = $data['vendor_notes'];
        }

        if (array_key_exists('next_follow_up_at', $data)) {
            $payload['next_follow_up_at'] = $data['next_follow_up_at'];
        }

        DB::table('contact_logs')
            ->where('id', $leadId)
            ->update($payload);

        $this->recalculateVendorResponseStats($userId);

        $lead = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->leftJoin('users', 'contact_logs.user_id', '=', 'users.id')
            ->where('contact_logs.id', $leadId)
            ->select([
                'contact_logs.id',
                'contact_logs.user_id',
                'contact_logs.contact_type',
                'contact_logs.message',
                'contact_logs.wants_whatsapp_reply',
                'contact_logs.lead_status',
                'contact_logs.vendor_notes',
                'contact_logs.next_follow_up_at',
                'contact_logs.created_at',
                'ads.id as ad_id',
                'ads.title as ad_title',
                'ads.price as ad_price',
                'users.name as user_name',
                'users.avatar as user_avatar',
                'users.phone as user_phone',
                'users.email as user_email',
            ])
            ->first();

        if ($lead) {
            $lead->user_avatar = StorageUrlHelper::url($lead->user_avatar);
        }

        return $lead;
    }

    public function replyCrmLead(int $userId, int $leadId, string $reply): ?object
    {
        $existing = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('contact_logs.id', $leadId)
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select([
                'contact_logs.id',
                'contact_logs.lead_status',
                'contact_logs.vendor_notes',
                'contact_logs.first_responded_at',
            ])
            ->first();

        if (! $existing) {
            return null;
        }

        $trimmedReply = trim($reply);
        $stamp = now()->format('Y-m-d H:i');
        $entry = "[رد {$stamp}]: {$trimmedReply}";
        $combinedNotes = trim((string) ($existing->vendor_notes ?? ''));
        $nextNotes = $combinedNotes !== '' ? "{$combinedNotes}\n{$entry}" : $entry;

        $payload = [
            'vendor_notes' => mb_substr($nextNotes, 0, 2000),
            'updated_at' => now(),
        ];

        if (($existing->lead_status ?? 'new') === 'new') {
            $payload['lead_status'] = 'contacted';
        }

        if ($existing->first_responded_at === null) {
            $payload['first_responded_at'] = now();
        }

        DB::table('contact_logs')
            ->where('id', $leadId)
            ->update($payload);

        $this->recalculateVendorResponseStats($userId);

        $lead = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->leftJoin('users', 'contact_logs.user_id', '=', 'users.id')
            ->where('contact_logs.id', $leadId)
            ->select([
                'contact_logs.id',
                'contact_logs.user_id',
                'contact_logs.contact_type',
                'contact_logs.message',
                'contact_logs.wants_whatsapp_reply',
                'contact_logs.lead_status',
                'contact_logs.vendor_notes',
                'contact_logs.next_follow_up_at',
                'contact_logs.created_at',
                'ads.id as ad_id',
                'ads.title as ad_title',
                'ads.price as ad_price',
                'users.name as user_name',
                'users.avatar as user_avatar',
                'users.phone as user_phone',
                'users.email as user_email',
            ])
            ->first();

        if ($lead) {
            $lead->user_avatar = StorageUrlHelper::url($lead->user_avatar);
        }

        return $lead;
    }

    /**
     * @return array{avg_response_minutes: ?int, response_rate: int, tier: string, label: string, delayed_unanswered_count: int, total_leads: int}
     */
    public function getResponseReport(int $userId): array
    {
        $rows = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select([
                'contact_logs.lead_status',
                'contact_logs.first_responded_at',
                'contact_logs.created_at',
            ])
            ->orderByDesc('contact_logs.id')
            ->limit(200)
            ->get();

        $totalLeads = $rows->count();
        $respondedCount = 0;
        $totalMinutes = 0;
        $delayedUnanswered = 0;
        $cutoff = now()->subHours(2);

        foreach ($rows as $row) {
            if ($row->first_responded_at !== null) {
                $respondedCount++;
                $createdAt = Carbon::parse($row->created_at);
                $respondedAt = Carbon::parse($row->first_responded_at);
                $totalMinutes += max(1, (int) $createdAt->diffInMinutes($respondedAt));
            } elseif ($row->lead_status === 'new' && Carbon::parse($row->created_at)->lte($cutoff)) {
                $delayedUnanswered++;
            }
        }

        $avgMinutes = $respondedCount > 0 ? (int) round($totalMinutes / $respondedCount) : null;
        $responseRate = $totalLeads > 0 ? (int) round(($respondedCount / $totalLeads) * 100) : 0;

        if ($avgMinutes === null) {
            $tier = 'new';
            $label = 'معلن جديد';
        } elseif ($avgMinutes <= 60) {
            $tier = 'fast';
            $label = 'سريع الرد (خلال ساعة)';
        } elseif ($avgMinutes <= 360) {
            $tier = 'same_day';
            $label = 'يرد في نفس اليوم';
        } else {
            $tier = 'slow';
            $label = 'يتأخر في الرد';
        }

        return [
            'avg_response_minutes' => $avgMinutes,
            'response_rate' => $responseRate,
            'tier' => $tier,
            'label' => $label,
            'delayed_unanswered_count' => $delayedUnanswered,
            'total_leads' => $totalLeads,
        ];
    }

    private function recalculateVendorResponseStats(int $userId): void
    {
        $report = $this->getResponseReport($userId);

        DB::table('vendor_profiles')
            ->where('user_id', $userId)
            ->update([
                'avg_response_minutes' => $report['avg_response_minutes'],
                'response_rate' => $report['response_rate'],
                'updated_at' => now(),
            ]);

        Cache::forget("vendor_profile_{$userId}");
        CacheVersion::bump('vendors', 'ads', 'dashboard', 'home', 'marketplace', 'search');
    }

    // الإحصائيات التفصيلية لكل إعلان
    public function getAnalytics(int $userId): array
    {
        $clickStatsSub = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->selectRaw("
                contact_logs.ad_id,
                SUM(CASE WHEN contact_logs.contact_type = 'whatsapp' THEN 1 ELSE 0 END) as whatsapp_clicks,
                SUM(CASE WHEN contact_logs.contact_type = 'phone' THEN 1 ELSE 0 END) as phone_clicks
            ")
            ->groupBy('contact_logs.ad_id');

        // أداء كل إعلان
        $adsPerformance = DB::table('ads')
            ->leftJoin('ad_images', function ($join) {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->leftJoinSub($clickStatsSub, 'click_stats', function ($join) {
                $join->on('click_stats.ad_id', '=', 'ads.id');
            })
            ->where('ads.user_id', $userId)
            ->whereNull('ads.deleted_at')
            ->select([
                'ads.id',
                'ads.title',
                'ads.status',
                'ads.views_count',
                'ads.contacts_count',
                'ads.created_at',
                'ad_images.path as main_image',
                DB::raw('COALESCE(click_stats.whatsapp_clicks, 0) as whatsapp_clicks'),
                DB::raw('COALESCE(click_stats.phone_clicks, 0) as phone_clicks'),
            ])
            ->orderByDesc('ads.views_count')
            ->limit(10)
            ->get();

        StorageUrlHelper::transformCollection($adsPerformance, 'main_image');

        // التواصل حسب النوع
        $contactsByType = DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->where('ads.user_id', $userId)
            ->selectRaw('contact_type, COUNT(*) as count')
            ->groupBy('contact_type')
            ->get();

        // المشاهدات آخر 7 أيام
        $viewsLast7Days = DB::table('ads')
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, SUM(views_count) as views')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'ads_performance' => $adsPerformance,
            'contacts_by_type' => $contactsByType,
            'views_last_7days' => $viewsLast7Days,
        ];
    }

    // تقييماتي
    public function getMyReviews(int $vendorId): object
    {
        $result = DB::table('reviews')
            ->join('users', 'reviews.reviewer_id', '=', 'users.id')
            ->leftJoin('ads', 'reviews.ad_id', '=', 'ads.id')
            ->where('reviews.vendor_profile_id', $vendorId)
            ->where('reviews.is_approved', true)
            ->select([
                'reviews.id',
                'reviews.rating',
                'reviews.comment',
                'reviews.created_at',
                'users.name as reviewer_name',
                'users.avatar as reviewer_avatar',
                'ads.id as ad_id',
                'ads.title as ad_title',
            ])
            ->orderByDesc('reviews.created_at')
            ->paginate(15);

        // تحويل صور الأفاتار
        collect($result->items())->transform(function ($item) {
            $item->reviewer_avatar = StorageUrlHelper::url($item->reviewer_avatar);

            return $item;
        });

        return $result;
    }

    // الإعلان الأكثر مشاهدة
    public function getMostViewedAd(int $userId): ?object
    {
        $result = DB::table('ads')
            ->leftJoin('ad_images', function ($join) {
                $join->on('ad_images.ad_id', '=', 'ads.id')
                    ->where('ad_images.is_main', true);
            })
            ->join('areas', 'ads.area_id', '=', 'areas.id')
            ->join('cities', 'areas.city_id', '=', 'cities.id')
            ->where('ads.user_id', $userId)
            ->where('ads.status', 'active')
            ->whereNull('ads.deleted_at')
            ->select([
                'ads.id',
                'ads.title',
                'ads.price',
                'ads.price_unit',
                'ads.views_count',
                'ads.contacts_count',
                'areas.name as area_name',
                'cities.name as city_name',
                'ad_images.path as main_image',
            ])
            ->orderByDesc('ads.views_count')
            ->first();

        if ($result) {
            StorageUrlHelper::transformField($result, 'main_image');
        }

        return $result;
    }

    // أحدث الأنشطة (notifications + contact_logs)
    public function getRecentActivities(int $vendorId): object
    {
        return DB::table('contact_logs')
            ->join('ads', 'contact_logs.ad_id', '=', 'ads.id')
            ->leftJoin('users', 'contact_logs.user_id', '=', 'users.id')
            ->where('ads.vendor_profile_id', $vendorId)
            ->select([
                'contact_logs.id',
                'contact_logs.contact_type as type',
                'contact_logs.created_at',
                'ads.title as ad_title',
                'ads.id as ad_id',
                'users.name as user_name',
            ])
            ->orderByDesc('contact_logs.created_at')
            ->limit(10)
            ->get();
    }
}
