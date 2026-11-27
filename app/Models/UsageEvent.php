<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UsageEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event_type',
        'user_id',
        'ad_id',
        'vendor_profile_id',
        'marketplace_id',
        'city_id',
        'area_id',
        'meta',
        'ip_hash',
        'created_at',
    ];

    protected $casts = [
        'event_type' => UsageEventType::class,
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
