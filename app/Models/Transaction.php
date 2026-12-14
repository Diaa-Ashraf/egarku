<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'vendor_profile_id', 'plan_id', 'ad_id', 'banner_id',
        'featured_partner_id', // ✅ جديد
        'payable_type', 'payable_id',
        'amount', 'type', 'method', 'status', 'reference', 'proof_image', 'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function vendorProfile()
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function ad()
    {
        return $this->belongsTo(Ad::class);
    }

    public function banner()
    {
        return $this->belongsTo(Banner::class);
    }

    public function featuredPartner()
    {
        return $this->belongsTo(FeaturedPartner::class);
    } // ✅ جديد

    public function scopeCompleted($q)
    {
        return $q->where('status', 'completed');
    }

    public function scopeThisMonth($q)
    {
        return $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
    }
}
