<?php

declare(strict_types=1);

namespace App\Models;

use App\Helpers\StorageUrlHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        $image = $this->attributes['image'] ?? null;
        if (! $image) {
            return null;
        }

        return StorageUrlHelper::url($image);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('expires_at', '>', now());
    }

    public function scopeInPosition(Builder $q, string $p): Builder
    {
        return $q->where('position', $p);
    }
}
