<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CorporateBillingCycle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorporateUnitAllocation extends Model
{
    protected $fillable = [
        'corporate_account_id',
        'housing_request_id',
        'ad_id',
        'contract_id',
        'occupant_name',
        'occupant_phone',
        'billing_cycle',
        'rate_amount',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'billing_cycle' => CorporateBillingCycle::class,
        'rate_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class, 'corporate_account_id');
    }

    public function housingRequest(): BelongsTo
    {
        return $this->belongsTo(CorporateHousingRequest::class, 'housing_request_id');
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
