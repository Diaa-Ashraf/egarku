<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CorporateAccountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorporateAccount extends Model
{
    protected $fillable = [
        'owner_user_id',
        'company_name',
        'commercial_register',
        'tax_number',
        'industry',
        'contact_person',
        'contact_phone',
        'contact_email',
        'billing_email',
        'billing_address',
        'payment_terms_days',
        'credit_limit',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'status' => CorporateAccountStatus::class,
        'credit_limit' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function housingRequests(): HasMany
    {
        return $this->hasMany(CorporateHousingRequest::class, 'corporate_account_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CorporateUnitAllocation::class, 'corporate_account_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CorporateInvoice::class, 'corporate_account_id');
    }
}
