<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContractPaymentStatus;
use App\Enums\ContractPaymentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractPayment extends Model
{
    protected $fillable = [
        'contract_id',
        'payer_id',
        'payment_type',
        'due_date',
        'amount',
        'paid_amount',
        'paid_at',
        'status',
        'days_late',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'payment_type' => ContractPaymentType::class,
        'status' => ContractPaymentStatus::class,
        'due_date' => 'date:Y-m-d',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'days_late' => 'integer',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'contract_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
