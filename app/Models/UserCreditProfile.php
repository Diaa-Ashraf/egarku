<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CreditTier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserCreditProfile extends Model
{
    protected $fillable = [
        'user_id',
        'score',
        'tier',
        'on_time_payments_count',
        'late_payments_count',
        'completed_contracts_count',
        'disputes_count',
        'average_rating',
        'reviews_count',
        'fee_discount_pct',
        'deposit_installments_eligible',
        'last_calculated_at',
    ];

    protected $casts = [
        'tier' => CreditTier::class,
        'average_rating' => 'decimal:2',
        'deposit_installments_eligible' => 'boolean',
        'last_calculated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(CreditScoreEvent::class, 'user_id', 'user_id');
    }
}
