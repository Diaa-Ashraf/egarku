<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GuaranteedRentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuaranteedRentEnquiry extends Model
{
    protected $fillable = [
        'user_id',
        'ad_id',
        'city_id',
        'area_id',
        'property_address',
        'expected_market_rent',
        'guaranteed_offer_rent',
        'management_fee_pct',
        'contract_months',
        'status',
        'admin_notes',
        'contract_id',
    ];

    protected $casts = [
        'status' => GuaranteedRentStatus::class,
        'expected_market_rent' => 'decimal:2',
        'guaranteed_offer_rent' => 'decimal:2',
        'management_fee_pct' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'contract_id');
    }
}
