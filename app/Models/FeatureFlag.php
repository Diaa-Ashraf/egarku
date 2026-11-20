<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FeatureFlagStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class FeatureFlag extends Model
{
    protected $fillable = [
        'key',
        'name_ar',
        'description_ar',
        'phase',
        'status',
        'allowed_city_ids',
        'allowed_area_ids',
        'config',
        'activated_at',
    ];

    protected $casts = [
        'phase' => 'integer',
        'status' => FeatureFlagStatus::class,
        'allowed_city_ids' => 'array',
        'allowed_area_ids' => 'array',
        'config' => 'array',
        'activated_at' => 'datetime',
    ];

    public function waitlists(): HasMany
    {
        return $this->hasMany(FeatureWaitlist::class, 'feature_key', 'key');
    }

    protected static function booted(): void
    {
        static::saving(static function (self $flag): void {
            if ($flag->status === FeatureFlagStatus::Live && $flag->activated_at === null) {
                $flag->activated_at = now();
            }
        });

        $flushCache = static function (self $flag): void {
            Cache::forget('feature_flags_all');
            Cache::forget("feature_flag_{$flag->key}");
        };

        static::saved($flushCache);
        static::deleted($flushCache);
    }
}
