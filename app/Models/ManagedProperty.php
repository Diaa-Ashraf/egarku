<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ManagedPropertyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagedProperty extends Model
{
    protected $fillable = [
        'owner_user_id',
        'ad_id',
        'property_title',
        'nightly_rate',
        'monthly_target_revenue',
        'commission_pct',
        'gross_revenue_to_date',
        'expenses_to_date',
        'owner_net_payout_to_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'status' => ManagedPropertyStatus::class,
        'nightly_rate' => 'decimal:2',
        'monthly_target_revenue' => 'decimal:2',
        'commission_pct' => 'decimal:2',
        'gross_revenue_to_date' => 'decimal:2',
        'expenses_to_date' => 'decimal:2',
        'owner_net_payout_to_date' => 'decimal:2',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }
}
