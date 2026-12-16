<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RentalContract extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'contract_number',
        'contract_type',
        'ad_id',
        'landlord_id',
        'tenant_id',
        'corporate_account_id',
        'billing_cycle',
        'rent_amount',
        'deposit_amount',
        'platform_fee_amount',
        'start_date',
        'end_date',
        'status',
        'landlord_signed_at',
        'tenant_signed_at',
        'terms_snapshot',
        'pdf_path',
    ];

    protected $casts = [
        'contract_type' => ContractType::class,
        'status' => ContractStatus::class,
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'landlord_signed_at' => 'datetime',
        'tenant_signed_at' => 'datetime',
        'terms_snapshot' => 'array',
        'rent_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'platform_fee_amount' => 'decimal:2',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class)->withTrashed();
    }

    public function landlord(): BelongsTo
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ContractPayment::class, 'contract_id');
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'payable');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'contract_id');
    }

    public function roomApplication(): HasOne
    {
        return $this->hasOne(RoomApplication::class, 'contract_id');
    }

    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class, 'corporate_account_id');
    }

    public function corporateAllocation(): HasOne
    {
        return $this->hasOne(CorporateUnitAllocation::class, 'contract_id');
    }

    protected static function booted(): void
    {
        static::creating(static function (self $contract): void {
            if (empty($contract->contract_number)) {
                $contract->contract_number = self::generateUniqueContractNumber();
            }
        });
    }

    private static function generateUniqueContractNumber(): string
    {
        $year = now()->format('Y');

        do {
            $number = sprintf('EJK-%s-%s', $year, strtoupper(Str::random(6)));
        } while (self::withTrashed()->where('contract_number', $number)->exists());

        return $number;
    }
}
