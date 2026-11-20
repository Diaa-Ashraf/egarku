<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\FeatureFlagStatus;
use App\Services\FeatureFlagService;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    use ApiResponse;

    public function __construct(
        private FeatureFlagService $featureFlags
    ) {}

    public function handle(Request $request, Closure $next, string $featureKey): Response
    {
        $cityId = $request->filled('city_id') ? (int) $request->input('city_id') : null;
        $areaId = $request->filled('area_id') ? (int) $request->input('area_id') : null;

        if (! $this->featureFlags->isEnabled($featureKey, $cityId, $areaId)) {
            $mode = $this->featureFlags->mode($featureKey);

            $message = match ($mode) {
                FeatureFlagStatus::Waitlist => 'هذه الميزة قريباً في إيجاركو — يمكنك التسجيل في قائمة الانتظار',
                FeatureFlagStatus::Pilot => 'هذه الميزة متاحة حالياً في مناطق تجريبية محددة فقط',
                default => 'هذه الميزة غير مفعّلة حالياً',
            };

            return $this->error($message, 403, [
                'feature_key' => $featureKey,
                'feature_status' => $mode->value,
            ]);
        }

        return $next($request);
    }
}
