<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\UsageEventType;
use App\Helpers\StorageUrlHelper;
use App\Models\Ad;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class SinglePlayerService
{
    public function normalizeSource(?string $rawSource): string
    {
        $normalized = strtolower(trim((string) $rawSource));

        return match ($normalized) {
            'wa', 'whatsapp' => 'whatsapp',
            'fb', 'facebook' => 'facebook',
            'search', 'ejarku_search' => 'ejarku_search',
            'match', 'matching' => 'matching',
            default => 'direct',
        };
    }

    public function recordDailyEvent(int $adId, ?string $rawSource, string $metric): void
    {
        if (! in_array($metric, ['views_count', 'whatsapp_clicks', 'phone_clicks', 'inquiries_count'], true)) {
            return;
        }

        $source = $this->normalizeSource($rawSource);
        $statDate = now()->toDateString();
        $now = now();

        DB::table('ad_daily_stats')->upsert(
            [[
                'ad_id' => $adId,
                'stat_date' => $statDate,
                'source' => $source,
                'views_count' => $metric === 'views_count' ? 1 : 0,
                'whatsapp_clicks' => $metric === 'whatsapp_clicks' ? 1 : 0,
                'phone_clicks' => $metric === 'phone_clicks' ? 1 : 0,
                'inquiries_count' => $metric === 'inquiries_count' ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['ad_id', 'stat_date', 'source'],
            [$metric => DB::raw("ad_daily_stats.{$metric} + 1"), 'updated_at']
        );

        CacheVersion::bump("ad_stats_{$adId}");
    }

    /**
     * @return array{
     *     ad: Ad,
     *     availability: array{status: string, label: string, color: string, is_available: bool},
     *     owner_contact: array{whatsapp: ?string, phone: ?string, display_name: string, is_verified: bool, is_direct_owner_verified: bool},
     *     other_owner_ads: \Illuminate\Support\Collection,
     *     share_url: string
     * }
     */
    public function resolvePublicUnit(string $shareSlug, ?string $rawSource = null): array
    {
        $payload = CacheVersion::remember(
            'ads',
            'public_unit',
            ['slug' => $shareSlug],
            600,
            function () use ($shareSlug): array {
                $ad = Ad::query()
                    ->where('share_slug', $shareSlug)
                    ->where('status', 'active')
                    ->select([
                        'id',
                        'user_id',
                        'vendor_profile_id',
                        'marketplace_id',
                        'category_id',
                        'area_id',
                        'title',
                        'share_slug',
                        'description',
                        'price',
                        'price_unit',
                        'bedrooms_count',
                        'bathrooms_count',
                        'area_sqm',
                        'is_furnished',
                        'has_parking',
                        'pets_allowed',
                        'is_for_students',
                        'is_for_expats',
                        'is_b2b_ready',
                        'available_from',
                        'min_rental_months',
                        'availability_status',
                        'availability_updated_at',
                        'last_availability_confirmed_at',
                        'ownership_verified',
                        'is_verified_listing',
                        'virtual_tour_url',
                        'views_count',
                        'status',
                        'updated_at',
                        'created_at',
                    ])
                    ->with([
                        'images:id,ad_id,path,is_main,sort_order',
                        'area:id,name,city_id',
                        'area.city:id,name',
                        'category:id,name',
                        'vendorProfile:id,user_id,display_name,company_name,whatsapp,work_phone,is_verified,is_direct_owner_verified,advertiser_role,avg_rating,reviews_count',
                        'user:id,name,avatar,phone',
                    ])
                    ->first();

                if (! $ad) {
                    throw new ModelNotFoundException('الوحدة غير موجودة');
                }

                $statusEnum = $ad->availability_status instanceof AvailabilityStatus
                    ? $ad->availability_status
                    : (AvailabilityStatus::tryFrom((string) $ad->availability_status) ?? AvailabilityStatus::Available);

                $otherOwnerAds = Ad::query()
                    ->active()
                    ->available()
                    ->where('user_id', $ad->user_id)
                    ->where('id', '!=', $ad->id)
                    ->select(['id', 'title', 'share_slug', 'price', 'price_unit', 'area_id', 'bedrooms_count'])
                    ->with([
                        'mainImage:id,ad_id,path',
                        'area:id,name,city_id',
                        'area.city:id,name',
                    ])
                    ->latest()
                    ->limit(4)
                    ->get()
                    ->map(static function (Ad $item): array {
                        return [
                            'id' => $item->id,
                            'title' => $item->title,
                            'share_slug' => $item->share_slug,
                            'share_url' => url("/u/{$item->share_slug}"),
                            'price' => (float) $item->price,
                            'price_unit' => $item->price_unit,
                            'bedrooms_count' => $item->bedrooms_count,
                            'area_name' => $item->area?->name,
                            'city_name' => $item->area?->city?->name,
                            'main_image' => StorageUrlHelper::url($item->mainImage?->path),
                        ];
                    })
                    ->values();

                $phone = $ad->vendorProfile?->work_phone ?: $ad->user?->phone;
                $whatsapp = $ad->vendorProfile?->whatsapp ?: $phone;

                return [
                    'ad' => $ad,
                    'availability' => [
                        'status' => $statusEnum->value,
                        'label' => $statusEnum->label(),
                        'color' => $statusEnum->color(),
                        'is_available' => $statusEnum === AvailabilityStatus::Available,
                    ],
                    'owner_contact' => [
                        'whatsapp' => $whatsapp,
                        'phone' => $phone,
                        'display_name' => $ad->vendorProfile?->display_name ?: ($ad->user?->name ?? 'المالك'),
                        'is_verified' => (bool) ($ad->vendorProfile?->is_verified ?? false),
                        'is_direct_owner_verified' => (bool) ($ad->ownership_verified || ($ad->vendorProfile?->is_direct_owner_verified ?? false)),
                    ],
                    'other_owner_ads' => $otherOwnerAds,
                    'share_url' => url("/u/{$ad->share_slug}"),
                ];
            }
        );

        /** @var Ad $ad */
        $ad = clone $payload['ad'];
        DB::table('ads')->where('id', $ad->id)->increment('views_count');
        $ad->views_count = (int) (DB::table('ads')->where('id', $ad->id)->value('views_count') ?? ((int) $ad->views_count + 1));
        if ($ad->user_id) {
            CacheVersion::bump("dashboard_u{$ad->user_id}");
        }
        $normalizedSource = $this->normalizeSource($rawSource);
        $this->recordDailyEvent($ad->id, $normalizedSource, 'views_count');
        app(UsageEventService::class)->record(UsageEventType::ShareLinkOpen, [
            'ad_id' => $ad->id,
            'vendor_profile_id' => $ad->vendor_profile_id,
            'marketplace_id' => $ad->marketplace_id ?? null,
            'area_id' => $ad->area_id,
            'meta' => $rawSource ? ['source' => $normalizedSource] : [],
        ]);
        $payload['ad'] = $ad;
        $payload['source'] = $normalizedSource;

        return $payload;
    }

    public function updateAvailability(int $adId, string $statusValue, int $userId): Ad
    {
        $ad = Ad::findOrFail($adId);

        if ($ad->user_id !== $userId) {
            throw new \Exception('غير مصرح بتعديل حالة هذه الوحدة', 403);
        }

        $statusEnum = AvailabilityStatus::from($statusValue);

        $ad->update([
            'availability_status' => $statusEnum->value,
            'availability_updated_at' => now(),
        ]);

        return $ad->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function getShareKit(int $adId, int $userId, int $days = 30): array
    {
        $meta = CacheVersion::remember(
            'ads',
            'share_kit_meta',
            ['ad_id' => $adId, 'user_id' => $userId],
            120,
            function () use ($adId, $userId): array {
                $ad = Ad::query()
                    ->select([
                        'id',
                        'user_id',
                        'vendor_profile_id',
                        'area_id',
                        'title',
                        'share_slug',
                        'price',
                        'price_unit',
                        'bedrooms_count',
                        'area_sqm',
                        'ownership_verified',
                        'availability_status',
                        'availability_updated_at',
                    ])
                    ->with([
                        'area:id,name,city_id',
                        'area.city:id,name',
                        'vendorProfile:id,is_direct_owner_verified',
                    ])
                    ->findOrFail($adId);

                if ($ad->user_id !== $userId) {
                    throw new \Exception('غير مصرح بالوصول لأدوات مشاركة هذه الوحدة', 403);
                }

                $baseUrl = url("/u/{$ad->share_slug}");
                $whatsappUrl = $baseUrl.'?src=wa';
                $facebookUrl = $baseUrl.'?src=fb';

                $location = trim(($ad->area?->city?->name ?? '').' - '.($ad->area?->name ?? ''), ' -');
                $priceUnitLabel = match ($ad->price_unit) {
                    'daily' => 'يومياً',
                    'weekly' => 'أسبوعياً',
                    'yearly' => 'سنوياً',
                    default => 'شهرياً',
                };
                $priceLine = number_format((float) $ad->price).' ج.م '.$priceUnitLabel;
                $ownerTag = ($ad->ownership_verified || $ad->vendorProfile?->is_direct_owner_verified)
                    ? 'من المالك مباشرة بدون عمولة وسيط'
                    : 'متاح للمعاينة والتعاقد المنظم';

                $whatsappCopy = "{$ad->title}\n"
                    .($location !== '' ? "الموقع: {$location}\n" : '')
                    ."الإيجار: {$priceLine}\n"
                    ."{$ownerTag}\n"
                    ."التفاصيل والصور والتواصل المباشر عبر الرابط:\n{$whatsappUrl}";

                $facebookCopy = "{$ad->title} — {$priceLine}\n"
                    .($location !== '' ? "المنطقة: {$location} | " : '')
                    ."{$ownerTag}\n"
                    .($ad->bedrooms_count ? "عدد الغرف: {$ad->bedrooms_count} | " : '')
                    .($ad->area_sqm ? "المساحة: {$ad->area_sqm} م2\n" : "\n")
                    ."لمشاهدة الصور الكاملة وحالة التوفر اللحظية وحجز المعاينة:\n{$facebookUrl}";

                $statusEnum = $ad->availability_status instanceof AvailabilityStatus
                    ? $ad->availability_status
                    : (AvailabilityStatus::tryFrom((string) $ad->availability_status) ?? AvailabilityStatus::Available);

                return [
                    'ad' => [
                        'id' => $ad->id,
                        'title' => $ad->title,
                        'share_slug' => $ad->share_slug,
                        'availability_status' => $statusEnum->value,
                        'availability_label' => $statusEnum->label(),
                        'availability_updated_at' => $ad->availability_updated_at?->toIso8601String(),
                    ],
                    'links' => [
                        'direct_url' => $baseUrl,
                        'whatsapp_url' => $whatsappUrl,
                        'facebook_url' => $facebookUrl,
                    ],
                    'copy' => [
                        'whatsapp_copy' => $whatsappCopy,
                        'facebook_copy' => $facebookCopy,
                    ],
                ];
            }
        );

        // Cache analytics under per-ad version so every new visit or click invalidates immediately
        $analytics = CacheVersion::remember(
            "ad_stats_{$adId}",
            'share_kit_analytics',
            ['ad_id' => $adId, 'days' => $days],
            120,
            static function () use ($adId, $days): array {
                $sinceDate = now()->subDays(max(1, min(365, $days)))->toDateString();

                $rows = DB::table('ad_daily_stats')
                    ->where('ad_id', $adId)
                    ->where('stat_date', '>=', $sinceDate)
                    ->select([
                        'stat_date',
                        'source',
                        'views_count',
                        'whatsapp_clicks',
                        'phone_clicks',
                        'inquiries_count',
                    ])
                    ->orderBy('stat_date')
                    ->get();

                $totals = [
                    'views_count' => 0,
                    'whatsapp_clicks' => 0,
                    'phone_clicks' => 0,
                    'inquiries_count' => 0,
                ];

                $bySource = [];
                $dailyTrendMap = [];

                foreach ($rows as $row) {
                    $totals['views_count'] += (int) $row->views_count;
                    $totals['whatsapp_clicks'] += (int) $row->whatsapp_clicks;
                    $totals['phone_clicks'] += (int) $row->phone_clicks;
                    $totals['inquiries_count'] += (int) $row->inquiries_count;

                    if (! isset($bySource[$row->source])) {
                        $bySource[$row->source] = [
                            'source' => $row->source,
                            'views_count' => 0,
                            'whatsapp_clicks' => 0,
                            'phone_clicks' => 0,
                            'inquiries_count' => 0,
                        ];
                    }
                    $bySource[$row->source]['views_count'] += (int) $row->views_count;
                    $bySource[$row->source]['whatsapp_clicks'] += (int) $row->whatsapp_clicks;
                    $bySource[$row->source]['phone_clicks'] += (int) $row->phone_clicks;
                    $bySource[$row->source]['inquiries_count'] += (int) $row->inquiries_count;

                    if (! isset($dailyTrendMap[$row->stat_date])) {
                        $dailyTrendMap[$row->stat_date] = [
                            'stat_date' => $row->stat_date,
                            'views_count' => 0,
                            'whatsapp_clicks' => 0,
                            'phone_clicks' => 0,
                            'inquiries_count' => 0,
                        ];
                    }
                    $dailyTrendMap[$row->stat_date]['views_count'] += (int) $row->views_count;
                    $dailyTrendMap[$row->stat_date]['whatsapp_clicks'] += (int) $row->whatsapp_clicks;
                    $dailyTrendMap[$row->stat_date]['phone_clicks'] += (int) $row->phone_clicks;
                    $dailyTrendMap[$row->stat_date]['inquiries_count'] += (int) $row->inquiries_count;
                }

                return [
                    'period_days' => $days,
                    'totals' => $totals,
                    'by_source' => array_values($bySource),
                    'daily_trend' => array_values($dailyTrendMap),
                ];
            }
        );

        return [
            ...$meta,
            'analytics' => $analytics,
        ];
    }
}
