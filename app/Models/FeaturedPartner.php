<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeaturedPartner extends Model
{
    protected $fillable = [
        'marketplace_id', 'vendor_profile_id',
        'name', 'logo', 'website',
        'price', 'starts_at', 'expires_at', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where('expires_at', '>', now())
            ->orderBy('sort_order');
    }

    // null = يظهر في كل الأسواق
    public function scopeInMarketplace(Builder $q, int $marketplaceId): Builder
    {
        return $q->where(fn (Builder $sub): Builder => $sub->where('marketplace_id', $marketplaceId)
            ->orWhereNull('marketplace_id')
        );
    }

    protected static function booted(): void
    {
        $clearPartnerCache = static function (): void {
            CacheVersion::bump('home', 'marketplace');
        };

        static::saved($clearPartnerCache);
        static::deleted($clearPartnerCache);
    }
}
