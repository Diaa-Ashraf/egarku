<?php

namespace App\Repositories;

use App\Interfaces\PlanRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlanRepository implements PlanRepositoryInterface
{
    // الباقات — Cache يوم كامل (بيانات شبه ثابتة)
    public function getAllActive(): object
    {
        return Cache::remember('plans_all', now()->addDay(), function () {
            return DB::table('plans')
                ->where('is_active', true)
                ->select([
                    'id',
                    'name',
                    'slug',
                    'target_audience',
                    'price',
                    'duration_days',
                    'ad_limit',
                    'featured_limit',
                    'has_banner',
                    'has_analytics',
                    'has_support',
                    'includes_verified_badge',
                    'includes_owner_badge',
                    'matching_leads_limit',
                    'has_single_player_pro',
                    'marketing_boost_credits',
                    'priority_matching_boost',
                    'features_json',
                    'sort_order',
                ])
                ->orderBy('sort_order')
                ->get()
                ->map(static function (object $plan): object {
                    $plan->includes_verified_badge = (bool) $plan->includes_verified_badge;
                    $plan->includes_owner_badge = (bool) $plan->includes_owner_badge;
                    $plan->has_single_player_pro = (bool) $plan->has_single_player_pro;
                    $plan->features_json = is_string($plan->features_json)
                        ? (json_decode($plan->features_json, true) ?? [])
                        : ($plan->features_json ?? []);

                    return $plan;
                });
        });
    }

    public function findById(int $id): ?object
    {
        return DB::table('plans')
            ->where('id', $id)
            ->where('is_active', true)
            ->first();
    }
}
