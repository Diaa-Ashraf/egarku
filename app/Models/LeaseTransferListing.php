<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeaseTransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseTransferListing extends Model
{
    protected $fillable = [
        'seller_user_id',
        'ad_id',
        'original_contract_id',
        'title',
        'monthly_rent',
        'remaining_months',
        'deposit_to_transfer',
        'seller_fee_amount',
        'buyer_user_id',
        'new_contract_id',
        'landlord_approved_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'status' => LeaseTransferStatus::class,
        'monthly_rent' => 'decimal:2',
        'deposit_to_transfer' => 'decimal:2',
        'seller_fee_amount' => 'decimal:2',
        'landlord_approved_at' => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_user_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function originalContract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'original_contract_id');
    }

    public function newContract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'new_contract_id');
    }
}
