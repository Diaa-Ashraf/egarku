<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoomApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomApplication extends Model
{
    protected $fillable = [
        'room_listing_id',
        'ad_id',
        'applicant_id',
        'move_in_date',
        'stay_months',
        'occupation',
        'monthly_income',
        'smoker',
        'has_pets',
        'gender',
        'message',
        'compatibility_score',
        'status',
        'host_notes',
        'responded_at',
        'contract_id',
    ];

    protected $casts = [
        'status' => RoomApplicationStatus::class,
        'move_in_date' => 'date:Y-m-d',
        'monthly_income' => 'decimal:2',
        'smoker' => 'boolean',
        'has_pets' => 'boolean',
        'responded_at' => 'datetime',
    ];

    public function roomListing(): BelongsTo
    {
        return $this->belongsTo(RoomListing::class, 'room_listing_id');
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'contract_id');
    }
}
