<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'marketplace_id',
        'vendor_profile_id',
        'city_id',
        'image',
        'link',
        'position',
        'price',
        'starts_at',
        'expires_at',
        'is_active',
        'impressions',
        'clicks',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $appends = ['image_url'];

    public function marketplace()
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function vendorProfile()
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->where('expires_at', '>', now());
    }

    public function scopeInPosition($q, string $p)
    {
        return $q->where('position', $p);
    }

    protected static function booted(): void
    {
        $clearBannerCache = function (Banner $banner) {
            // مسح كاش الصفحة الرئيسية (أعلى ووسط)
            \Illuminate\Support\Facades\Cache::forget('banners_homepage_top_');
            \Illuminate\Support\Facades\Cache::forget('banners_homepage_mid_');

            // مسح كاش كل المحافظات
            $cityIds = \App\Models\City::pluck('id');
            foreach ($cityIds as $cid) {
                \Illuminate\Support\Facades\Cache::forget("banners_homepage_top_{$cid}");
                \Illuminate\Support\Facades\Cache::forget("banners_homepage_mid_{$cid}");
            }

            // مسح كاش الأسواق
            $positions = ['homepage_top', 'homepage_mid', 'search_page', 'sidebar'];
            $marketplaceIds = \App\Models\Marketplace::pluck('id');

            foreach ($marketplaceIds as $mid) {
                foreach ($positions as $pos) {
                    \Illuminate\Support\Facades\Cache::forget("banners_{$pos}_{$mid}");
                }
                \Illuminate\Support\Facades\Cache::forget("banner_middle_{$mid}");
            }

            if ($banner->marketplace_id) {
                foreach ($positions as $pos) {
                    \Illuminate\Support\Facades\Cache::forget("banners_{$pos}_{$banner->marketplace_id}");
                }
                \Illuminate\Support\Facades\Cache::forget("banner_middle_{$banner->marketplace_id}");
            }
        };

        static::saved($clearBannerCache);
        static::deleted($clearBannerCache);
    }
}
