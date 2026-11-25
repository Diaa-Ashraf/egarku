<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marketplace extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'image', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('sort_order');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(MarketplaceField::class)->orderBy('sort_order');
    }

    public function amenities(): HasMany
    {
        return $this->hasMany(Amenity::class);
    }

    public function vendorProfiles(): HasMany
    {
        return $this->hasMany(VendorProfile::class);
    }

    public function featuredPartners(): HasMany
    {
        return $this->hasMany(FeaturedPartner::class);
    }

    public function banners(): HasMany
    {
        return $this->hasMany(Banner::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        $clearMarketplaceCache = static function (): void {
            CacheVersion::bump('home', 'marketplace', 'ads', 'search');
        };

        static::saved($clearMarketplaceCache);
        static::deleted($clearMarketplaceCache);
    }
}
