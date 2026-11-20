<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GenderPreference;
use App\Enums\RoomType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomListing extends Model
{
    protected $fillable = [
        'ad_id',
        'host_user_id',
        'room_type',
        'bed_count',
        'bathroom_shared',
        'gender_preference',
        'smoking_allowed',
        'pets_allowed',
        'guests_allowed',
        'quiet_hours_after',
        'utilities_included',
        'included_utilities',
        'monthly_rent',
        'deposit_amount',
        'min_stay_months',
        'max_occupants',
        'available_from',
        'house_rules',
        'is_active',
    ];

    protected $casts = [
        'room_type' => RoomType::class,
        'gender_preference' => GenderPreference::class,
        'bathroom_shared' => 'boolean',
        'smoking_allowed' => 'boolean',
        'pets_allowed' => 'boolean',
        'guests_allowed' => 'boolean',
        'utilities_included' => 'boolean',
        'included_utilities' => 'array',
        'monthly_rent' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'available_from' => 'date',
        'is_active' => 'boolean',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(RoomApplication::class, 'room_listing_id');
    }
}
