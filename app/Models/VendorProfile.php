<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Helpers\StorageUrlHelper;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class VendorProfile extends Model
{
    protected $attributes = [
        'advertiser_role' => 'owner',
        'is_direct_owner_verified' => false,
        'verification_level' => 'none',
    ];

    protected $fillable = [
        'user_id',
        'marketplace_id',
        'vendor_type',
        'advertiser_role',
        'display_name',
        'company_name',
        'work_phone',
        'whatsapp',
        'bio',
        'website',
        'is_verified',
        'is_direct_owner_verified',
        'owner_verified_at',
        'verification_doc',
        'verification_status',
        'verification_level',
        'avg_rating',
        'reviews_count',
        'avg_response_minutes',
        'response_rate',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_direct_owner_verified' => 'boolean',
        'owner_verified_at' => 'datetime',
        'advertiser_role' => AdvertiserRole::class,
        'verification_level' => VerificationLevel::class,
        'avg_response_minutes' => 'integer',
        'response_rate' => 'integer',
    ];

    /**
     * @return array{avg_minutes: ?int, response_rate: int, tier: string, label: string}
     */
    public function getResponseTimeMetaAttribute(): array
    {
        $minutes = $this->avg_response_minutes !== null ? (int) $this->avg_response_minutes : null;
        $rate = (int) ($this->response_rate ?? 0);

        if ($minutes === null) {
            $tier = 'new';
            $label = 'معلن جديد';
        } elseif ($minutes <= 60) {
            $tier = 'fast';
            $label = 'سريع الرد (خلال ساعة)';
        } elseif ($minutes <= 360) {
            $tier = 'same_day';
            $label = 'يرد في نفس اليوم';
        } else {
            $tier = 'slow';
            $label = 'يتأخر في الرد';
        }

        return [
            'avg_minutes' => $minutes,
            'response_rate' => $rate,
            'tier' => $tier,
            'label' => $label,
        ];
    }

    protected $appends = ['logo_url'];

    // -- Relations --------------------------------------------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function featuredPartners(): HasMany
    {
        return $this->hasMany(FeaturedPartner::class);
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function activeFeaturedPartner(): HasOne
    {
        return $this->hasOne(FeaturedPartner::class)
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(VendorSubscription::class)
            ->where('status', 'active')
            ->where('expires_at', '>', now());
    }

    public function currentUsage(): HasOne
    {
        return $this->hasOne(VendorUsage::class)
            ->where('month', now()->month)
            ->where('year', now()->year);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->relationLoaded('user')) {
            return null;
        }

        if ($this->user?->avatar) {
            return StorageUrlHelper::url($this->user->avatar);
        }

        return null;
    }

    public function getVerificationDocUrlAttribute(): ?string
    {
        $doc = $this->attributes['verification_doc'] ?? null;
        if (! $doc) {
            return null;
        }

        return StorageUrlHelper::url($doc);
    }

    // -- Helpers -----------------------------------------------
    public function isCompany(): bool
    {
        return $this->vendor_type === 'company';
    }

    public function canPostAd(): bool
    {
        $limit = $this->activeSubscription?->plan?->ad_limit ?? 3;
        if ($limit === -1) {
            return true;
        }

        return ($this->currentUsage?->ads_count ?? 0) < $limit;
    }

    public function canFeatureAd(): bool
    {
        $limit = $this->activeSubscription?->plan?->featured_limit ?? 0;
        if ($limit === -1) {
            return true;
        }

        return ($this->currentUsage?->featured_count ?? 0) < $limit;
    }

    // -- Scopes ------------------------------------------------
    public function scopeVerified(Builder $q): Builder
    {
        return $q->where('is_verified', true);
    }

    public function scopeInMarketplace(Builder $q, int $id): Builder
    {
        return $q->where('marketplace_id', $id);
    }

    public function scopeDirectOwners(Builder $q): Builder
    {
        return $q->where('is_direct_owner_verified', true);
    }

    protected static function booted(): void
    {
        $flushVendorCache = static function (self $vendor): void {
            CacheVersion::bump('vendors', 'ads', 'home', 'marketplace', 'search');

            $attributes = $vendor->getAttributes();
            $userId = $attributes['user_id'] ?? $vendor->getRawOriginal('user_id');
            if ($userId !== null) {
                Cache::forget("vendor_profile_{$userId}");
            }
        };

        static::saved($flushVendorCache);
        static::deleted($flushVendorCache);
    }
}
