<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ManagedPropertyStatus;
use App\Models\ManagedProperty;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ManagedPropertyService
{
    public function submitProperty(int $ownerId, array $data): ManagedProperty
    {
        return ManagedProperty::create([
            'owner_user_id' => $ownerId,
            'ad_id' => $data['ad_id'] ?? null,
            'property_title' => $data['property_title'],
            'nightly_rate' => $data['nightly_rate'] ?? null,
            'monthly_target_revenue' => $data['monthly_target_revenue'] ?? null,
            'commission_pct' => (float) ($data['commission_pct'] ?? 20.00),
            'status' => ManagedPropertyStatus::Onboarding->value,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function myProperties(int $ownerId, int $perPage = 15): LengthAwarePaginator
    {
        return ManagedProperty::query()
            ->where('owner_user_id', $ownerId)
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function recordMonthlyPerformance(int $propertyId, float $grossRevenue, float $expenses): ManagedProperty
    {
        $property = ManagedProperty::query()->findOrFail($propertyId);
        $commission = round($grossRevenue * ((float) $property->commission_pct / 100), 2);
        $netPayout = max(0.0, round($grossRevenue - $expenses - $commission, 2));

        $property->update([
            'status' => ManagedPropertyStatus::Active->value,
            'gross_revenue_to_date' => round((float) $property->gross_revenue_to_date + $grossRevenue, 2),
            'expenses_to_date' => round((float) $property->expenses_to_date + $expenses, 2),
            'owner_net_payout_to_date' => round((float) $property->owner_net_payout_to_date + $netPayout, 2),
        ]);

        return $property->fresh();
    }

    public function showProperty(int $ownerId, int $propertyId): ManagedProperty
    {
        $property = ManagedProperty::query()->findOrFail($propertyId);

        if ((int) $property->owner_user_id !== $ownerId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض هذه الوحدة.');
        }

        return $property;
    }
}
