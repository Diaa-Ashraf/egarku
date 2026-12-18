<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Jobs\DispatchMatchingAlertsJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Ad extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'availability_status' => 'available',
    ];

    protected $fillable = [
        'user_id',
        'vendor_profile_id',
        'import_batch_id',
        'marketplace_id',
        'category_id',
        'area_id',
        'title',
        'share_slug',
        'description',
        'price',
        'weekly_price',
        'price_unit',
        'status',
        'availability_status',
        'availability_updated_at',
        'rejection_reason',
        'is_featured',
        'featured_until',
        'is_for_expats',
        'is_for_students',
        'property_type',
        'bedrooms_count',
        'bathrooms_count',
        'area_sqm',
        'finishing_type',
        'is_furnished',
        'min_rental_months',
        'pets_allowed',
        'has_parking',
        'ownership_verified',
        'is_verified_listing',
        'verified_listing_at',
        'last_availability_confirmed_at',
        'availability_prompted_at',
        'auto_hidden_at',
        'is_b2b_ready',
        'is_flagged',
        'views_count',
        'contacts_count',
        'latitude',
        'longitude',
        'address',
        'virtual_tour_url',
        'expires_at',
        'available_from',
        'available_to',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_for_expats' => 'boolean',
        'is_for_students' => 'boolean',
        'is_furnished' => 'boolean',
        'pets_allowed' => 'boolean',
        'has_parking' => 'boolean',
        'ownership_verified' => 'boolean',
        'is_verified_listing' => 'boolean',
        'verified_listing_at' => 'datetime',
        'last_availability_confirmed_at' => 'datetime',
        'availability_prompted_at' => 'datetime',
        'auto_hidden_at' => 'datetime',
        'is_b2b_ready' => 'boolean',
        'is_flagged' => 'boolean',
        'weekly_price' => 'decimal:2',
        'availability_status' => AvailabilityStatus::class,
        'availability_updated_at' => 'datetime',
        'featured_until' => 'datetime',
        'expires_at' => 'datetime',
        'available_from' => 'date',
        'available_to' => 'date',
    ];

    // ── Relations ────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vendorProfile()
    {
        return $this->belongsTo(VendorProfile::class);
    }

    public function marketplace()
    {
        return $this->belongsTo(Marketplace::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function images()
    {
        return $this->hasMany(AdImage::class)->orderBy('sort_order');
    }

    public function mainImage()
    {
        return $this->hasOne(AdImage::class)->where('is_main', true);
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'ad_amenities');
    }

    public function fieldValues()
    {
        return $this->hasMany(AdFieldValue::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function contactLogs()
    {
        return $this->hasMany(ContactLog::class);
    }

    // ✅ جديد
    public function featuredPurchases()
    {
        return $this->hasMany(FeaturedPurchase::class);
    }

    // ✅ جديد
    public function savedBy()
    {
        return $this->belongsToMany(User::class, 'saved_ads');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(RentalContract::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(AdReport::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function matchInvitations(): HasMany
    {
        return $this->hasMany(AdMatchInvitation::class);
    }

    public function matchAlertLogs(): HasMany
    {
        return $this->hasMany(MatchAlertLog::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(AdDailyStat::class);
    }

    public function marketingOrders(): HasMany
    {
        return $this->hasMany(MarketingPackageOrder::class);
    }

    // ── Helpers ───────────────────────────────────────────────
    public function getField(string $key): ?string
    {
        return $this->fieldValues()
            ->whereHas('field', fn ($q) => $q->where('key', $key))
            ->first()?->value;
    }

    public function fieldsAsArray(): array
    {
        return $this->fieldValues->mapWithKeys(fn ($fv) => [$fv->field->key => $fv->value])->toArray();
    }

    // ── Scopes ────────────────────────────────────────────────
    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeAvailable($q)
    {
        return $q->where('availability_status', AvailabilityStatus::Available->value);
    }

    public function scopeDirectOwnerOnly($q)
    {
        return $q->where(static function ($sub): void {
            $sub->where('ownership_verified', true)
                ->orWhereHas('vendorProfile', static fn ($vp) => $vp->where('is_direct_owner_verified', true));
        });
    }

    public function scopeInCity($q, int $cityId)
    {
        return $q->whereHas('area', fn ($q) => $q->where('city_id', $cityId));
    }

    public function scopeInArea($q, int $areaId)
    {
        return $q->where('area_id', $areaId);
    }

    public function scopeForExpats($q)
    {
        return $q->where('is_for_expats', true);
    }

    public function scopeForStudents($q)
    {
        return $q->where('is_for_students', true);
    }

    public function roomListing()
    {
        return $this->hasOne(RoomListing::class, 'ad_id');
    }

    public function roomApplications()
    {
        return $this->hasMany(RoomApplication::class, 'ad_id');
    }

    public function scopeFeaturedFirst($q)
    {
        return $q->orderByDesc('is_featured')->orderByDesc('created_at');
    }

    public function scopeWithField($q, string $key, string $value)
    {
        return $q->whereHas('fieldValues', function ($q) use ($key, $value) {
            $q->where('value', $value)
                ->whereHas('field', fn ($q) => $q->where('key', $key));
        });
    }

    protected static function booted(): void
    {
        static::creating(static function (Ad $ad): void {
            if ($ad->vendor_profile_id === null && $ad->user_id !== null) {
                $ad->vendor_profile_id = VendorProfile::query()
                    ->where('user_id', $ad->user_id)
                    ->value('id');
            }

            if (empty($ad->share_slug)) {
                do {
                    $slug = Str::lower(Str::random(10));
                } while (static::withTrashed()->where('share_slug', $slug)->exists());

                $ad->share_slug = $slug;
            }
        });

        $clearAdCache = function (Ad $ad) {
            \Illuminate\Support\Facades\Cache::forget('home_featured_ads');
            \Illuminate\Support\Facades\Cache::forget('home_ads_by_marketplace');
            \Illuminate\Support\Facades\Cache::forget('home_latest_nearby_');
            \Illuminate\Support\Facades\Cache::forget("similar_ads_{$ad->id}");

            if ($ad->marketplace_id) {
                \Illuminate\Support\Facades\Cache::forget("featured_ads_marketplace_{$ad->marketplace_id}");
            }

            if ($ad->relationLoaded('area') && $ad->area?->city_id) {
                \Illuminate\Support\Facades\Cache::forget("home_latest_nearby_{$ad->area->city_id}");
            } elseif ($ad->area_id) {
                $cityId = \Illuminate\Support\Facades\DB::table('areas')->where('id', $ad->area_id)->value('city_id');
                if ($cityId) {
                    \Illuminate\Support\Facades\Cache::forget("home_latest_nearby_{$cityId}");
                }
            }
        };

        static::saved($clearAdCache);
        static::saved(static function (Ad $ad): void {
            $isAvailable = $ad->availability_status === AvailabilityStatus::Available
                || $ad->availability_status === AvailabilityStatus::Available->value;

            if ($ad->status === 'active' && $isAvailable && ($ad->wasRecentlyCreated || $ad->wasChanged('status'))) {
                DispatchMatchingAlertsJob::dispatch($ad->id)->afterCommit();
            }
        });
        static::deleted($clearAdCache);
    }
}
