<?php

namespace App\Models;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'marketplace_id',    // ✅ بدل enum - علاقة بالـ marketplace
        'vendor_type',       // ✅ individual / company  بدل الـ enum القديم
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
        // logo → Spatie Media Library - مش في الـ fillable
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_direct_owner_verified' => 'boolean',
        'owner_verified_at' => 'datetime',
        'advertiser_role' => AdvertiserRole::class,
        'verification_level' => VerificationLevel::class,
    ];

    protected $appends = ['logo_url', 'verification_doc_url'];

    // ── Relations ────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function marketplace()
    {
        return $this->belongsTo(Marketplace::class);
    }

    // ✅ جديد
    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(VendorSubscription::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function featuredPartners()
    {
        return $this->hasMany(FeaturedPartner::class);
    }

    // ✅ جديد
    public function banners()
    {
        return $this->hasMany(Banner::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function activeFeaturedPartner()
    {
        return $this->hasOne(FeaturedPartner::class)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function activeSubscription()
    {
        return $this->hasOne(VendorSubscription::class)
            ->where('status', 'active')
            ->where('expires_at', '>', now());
    }

    public function currentUsage()
    {
        return $this->hasOne(VendorUsage::class)
            ->where('month', now()->month)
            ->where('year', now()->year);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if ($this->user?->avatar) {
            return \App\Helpers\StorageUrlHelper::url($this->user->avatar);
        }

        return null;
    }

    public function getVerificationDocUrlAttribute(): ?string
    {
        if (! $this->verification_doc) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->verification_doc);
    }

    // ── Helpers ───────────────────────────────────────────────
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

    // ── Scopes ────────────────────────────────────────────────
    public function scopeVerified($q)
    {
        return $q->where('is_verified', true);
    }

    public function scopeInMarketplace($q, int $id)
    {
        return $q->where('marketplace_id', $id);
    }

    public function scopeDirectOwners($q)
    {
        return $q->where('is_direct_owner_verified', true);
    }

    protected static function booted(): void
    {
        $flushVendorCache = static function (self $vendor): void {
            Cache::forget("vendor_page_{$vendor->id}");
            Cache::forget("vendor_profile_{$vendor->user_id}");
        };

        static::saved($flushVendorCache);
        static::deleted($flushVendorCache);
    }
}
