<?php

namespace App\Models;

use App\Enums\PlanTargetAudience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Plan extends Model
{
    protected $attributes = [
        'target_audience' => 'all',
    ];

    protected $fillable = [
        // ✅ حذفنا marketplace_id - الباقات عامة لكل الأسواق
        'name',
        'slug',
        'target_audience',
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
        'price',
        'duration_days',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'target_audience' => PlanTargetAudience::class,
        'has_banner' => 'boolean',
        'has_analytics' => 'boolean',
        'has_support' => 'boolean',
        'includes_verified_badge' => 'boolean',
        'includes_owner_badge' => 'boolean',
        'has_single_player_pro' => 'boolean',
        'is_active' => 'boolean',
        'matching_leads_limit' => 'integer',
        'marketing_boost_credits' => 'integer',
        'priority_matching_boost' => 'integer',
        'features_json' => 'array',
    ];

    public function subscriptions()
    {
        return $this->hasMany(VendorSubscription::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        $flushCache = static function (): void {
            Cache::forget('plans_all');
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }
}
