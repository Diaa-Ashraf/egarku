<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class MarketingPackageOrder extends Model
{
    protected $fillable = [
        'order_number',
        'ad_id',
        'vendor_profile_id',
        'user_id',
        'package_code',
        'addons',
        'pricing_model',
        'upfront_amount',
        'success_fee_pct',
        'status',
        'sla_starts_at',
        'sla_deadline_at',
        'assigned_admin_id',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'package_code' => MarketingPackageCode::class,
        'status' => MarketingOrderStatus::class,
        'addons' => 'array',
        'upfront_amount' => 'decimal:2',
        'success_fee_pct' => 'decimal:2',
        'sla_starts_at' => 'datetime',
        'sla_deadline_at' => 'datetime',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'assigned_admin_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'payable');
    }

    protected static function booted(): void
    {
        static::creating(static function (self $order): void {
            if (empty($order->order_number)) {
                do {
                    $number = sprintf('MKT-%s-%s', now()->format('Y'), strtoupper(Str::random(6)));
                } while (static::where('order_number', $number)->exists());

                $order->order_number = $number;
            }
        });
    }
}
