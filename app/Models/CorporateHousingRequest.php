<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CorporateBillingCycle;
use App\Enums\CorporateRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CorporateHousingRequest extends Model
{
    protected $fillable = [
        'corporate_account_id',
        'request_number',
        'title',
        'purpose',
        'city_id',
        'area_id',
        'units_needed',
        'occupants_count',
        'billing_cycle',
        'duration_weeks',
        'duration_months',
        'move_in_date',
        'budget_per_unit',
        'furnished_required',
        'notes',
        'status',
    ];

    protected $casts = [
        'billing_cycle' => CorporateBillingCycle::class,
        'status' => CorporateRequestStatus::class,
        'move_in_date' => 'date',
        'budget_per_unit' => 'decimal:2',
        'furnished_required' => 'boolean',
    ];

    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class, 'corporate_account_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CorporateUnitAllocation::class, 'housing_request_id');
    }

    protected static function booted(): void
    {
        static::creating(static function (self $request): void {
            if (empty($request->request_number)) {
                $request->request_number = 'B2B-'.now()->format('Y').'-'.Str::upper(Str::random(6));
            }
        });
    }
}
