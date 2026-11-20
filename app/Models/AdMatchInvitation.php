<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatchInvitationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdMatchInvitation extends Model
{
    protected $fillable = [
        'ad_id',
        'vendor_profile_id',
        'landlord_id',
        'match_profile_id',
        'tenant_id',
        'match_score',
        'message',
        'status',
        'responded_at',
    ];

    protected $casts = [
        'status' => MatchInvitationStatus::class,
        'match_score' => 'integer',
        'responded_at' => 'datetime',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function matchProfile(): BelongsTo
    {
        return $this->belongsTo(TenantMatchProfile::class, 'match_profile_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }
}
