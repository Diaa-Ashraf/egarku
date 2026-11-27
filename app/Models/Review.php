<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewDirection;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'reviewer_id',
        'vendor_profile_id',
        'ad_id',
        'contract_id',
        'reviewee_id',
        'review_direction',
        'rating',
        'comment',
        'criteria_scores',
        'is_verified_deal',
        'is_verified_interaction',
        'published_at',
        'is_approved',
    ];

    protected $casts = [
        'review_direction' => ReviewDirection::class,
        'criteria_scores' => 'array',
        'is_verified_deal' => 'boolean',
        'is_verified_interaction' => 'boolean',
        'published_at' => 'datetime',
        'is_approved' => 'boolean',
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    public function vendorProfile(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'contract_id');
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('is_approved', true);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_approved', true)->whereNotNull('published_at');
    }

    public function scopeVerifiedDeal(Builder $q): Builder
    {
        return $q->where('is_verified_deal', true);
    }

    protected static function booted(): void
    {
        $flushReviewCache = static function (): void {
            CacheVersion::bump('ads', 'vendors');
        };

        static::saved($flushReviewCache);
        static::deleted($flushReviewCache);
    }
}
