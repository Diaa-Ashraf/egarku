<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantMatchProfile extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'marketplace_id',
        'city_id',
        'preferred_area_ids',
        'budget_min',
        'budget_max',
        'price_unit',
        'bedrooms_min',
        'bedrooms_max',
        'property_types',
        'finishing_types',
        'is_furnished',
        'move_in_date',
        'rental_duration_months',
        'pets_required',
        'parking_required',
        'direct_owner_only',
        'is_for_students',
        'is_for_expats',
        'min_match_score',
        'notify_instant',
        'notify_channels',
        'is_active',
        'last_notified_at',
    ];

    protected $casts = [
        'preferred_area_ids' => 'array',
        'property_types' => 'array',
        'finishing_types' => 'array',
        'notify_channels' => 'array',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'bedrooms_min' => 'integer',
        'bedrooms_max' => 'integer',
        'rental_duration_months' => 'integer',
        'min_match_score' => 'integer',
        'is_furnished' => 'boolean',
        'pets_required' => 'boolean',
        'parking_required' => 'boolean',
        'direct_owner_only' => 'boolean',
        'is_for_students' => 'boolean',
        'is_for_expats' => 'boolean',
        'notify_instant' => 'boolean',
        'is_active' => 'boolean',
        'move_in_date' => 'date',
        'last_notified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(AdMatchInvitation::class, 'match_profile_id');
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(MatchAlertLog::class, 'match_profile_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
