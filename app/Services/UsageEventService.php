<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UsageEventType;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\DB;

class UsageEventService
{
    /**
     * Record a platform usage event safely without impacting request latency or failing UX.
     *
     * @param  array<string, mixed>  $context
     */
    public function record(UsageEventType $type, array $context = []): void
    {
        try {
            $meta = is_array($context['meta'] ?? null) ? $context['meta'] : [];
            if (isset($meta['query']) && is_string($meta['query'])) {
                $meta['query'] = mb_substr($meta['query'], 0, 160);
            }
            if (isset($meta['question']) && is_string($meta['question'])) {
                $meta['question'] = mb_substr($meta['question'], 0, 160);
            }

            $ip = $context['ip'] ?? request()?->ip();
            $ipHash = is_string($ip) && $ip !== '' ? hash('sha256', $ip) : null;

            DB::table('usage_events')->insert([
                'event_type' => $type->value,
                'user_id' => isset($context['user_id'])
                    ? (int) $context['user_id']
                    : (auth('sanctum')->id() ?? auth()->id() ? (int) (auth('sanctum')->id() ?? auth()->id()) : null),
                'ad_id' => isset($context['ad_id']) ? (int) $context['ad_id'] : null,
                'vendor_profile_id' => isset($context['vendor_profile_id']) ? (int) $context['vendor_profile_id'] : null,
                'marketplace_id' => isset($context['marketplace_id']) ? (int) $context['marketplace_id'] : null,
                'city_id' => isset($context['city_id']) ? (int) $context['city_id'] : null,
                'area_id' => isset($context['area_id']) ? (int) $context['area_id'] : null,
                'meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'ip_hash' => $ipHash,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Usage analytics logging must never interrupt core user flows
        }
    }

    /**
     * Return top-demand areas ranked by views, clicks, and searches over the given days window.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topDemandAreas(?int $marketplaceId = null, int $days = 7, int $limit = 5): array
    {
        $since = now()->subDays(max(1, min(90, $days)));

        return CacheVersion::remember(
            'usage_events',
            'top_demand_areas',
            [
                'marketplace_id' => $marketplaceId ?? 0,
                'days' => $days,
                'limit' => $limit,
            ],
            300,
            static function () use ($marketplaceId, $since, $limit): array {
                $rows = DB::table('usage_events')
                    ->join('areas', 'usage_events.area_id', '=', 'areas.id')
                    ->join('cities', 'areas.city_id', '=', 'cities.id')
                    ->whereNotNull('usage_events.area_id')
                    ->where('usage_events.created_at', '>=', $since)
                    ->whereIn('usage_events.event_type', [
                        UsageEventType::AdView->value,
                        UsageEventType::PhoneClick->value,
                        UsageEventType::WhatsappClick->value,
                        UsageEventType::InquirySent->value,
                        UsageEventType::SearchPerformed->value,
                        UsageEventType::ZeroResultSearch->value,
                    ])
                    ->when($marketplaceId !== null, static fn ($q) => $q->where('usage_events.marketplace_id', $marketplaceId))
                    ->select([
                        'areas.id as area_id',
                        'areas.name as area_name',
                        'cities.name as city_name',
                        DB::raw('COUNT(*) as demand_score'),
                    ])
                    ->groupBy('areas.id', 'areas.name', 'cities.name')
                    ->orderByDesc('demand_score')
                    ->limit(max(1, min(20, $limit)))
                    ->get();

                return $rows->map(static fn (object $row): array => [
                    'area_id' => (int) $row->area_id,
                    'area_name' => (string) $row->area_name,
                    'city_name' => (string) $row->city_name,
                    'demand_score' => (int) $row->demand_score,
                ])->all();
            }
        );
    }
}
