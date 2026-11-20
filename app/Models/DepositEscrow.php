<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DepositEscrowStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositEscrow extends Model
{
    protected $fillable = [
        'contract_id',
        'landlord_id',
        'tenant_id',
        'deposit_amount',
        'protection_fee_amount',
        'held_amount',
        'released_to_tenant_amount',
        'deducted_for_landlord_amount',
        'checkin_photos',
        'checkout_photos',
        'dispute_reason',
        'resolution_notes',
        'status',
        'funded_at',
        'resolved_at',
    ];

    protected $casts = [
        'status' => DepositEscrowStatus::class,
        'deposit_amount' => 'decimal:2',
        'protection_fee_amount' => 'decimal:2',
        'held_amount' => 'decimal:2',
        'released_to_tenant_amount' => 'decimal:2',
        'deducted_for_landlord_amount' => 'decimal:2',
        'checkin_photos' => 'array',
        'checkout_photos' => 'array',
        'funded_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'contract_id');
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }
}
