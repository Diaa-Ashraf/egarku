<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Helpers\StorageUrlHelper;
use App\Models\UserNotification as Notification;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $guard_name = 'web';

    public $timestamps = true;

    protected $attributes = [
        'is_banned' => false,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'google_id',
        'avatar',
        'is_expat',
        'nationality',
        'city_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_expat' => 'boolean',
            'is_banned' => 'boolean',
            'banned_at' => 'datetime',
        ];
    }

    protected $appends = ['avatar_url'];

    public function isBanned(): bool
    {
        return (bool) ($this->getAttributes()['is_banned'] ?? false);
    }

    // -- Relations --------------------------------------------

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function vendorProfile(): HasOne
    {
        return $this->hasOne(VendorProfile::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function savedAds(): BelongsToMany
    {
        return $this->belongsToMany(Ad::class, 'saved_ads')->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function contactLogs(): HasMany
    {
        return $this->hasMany(ContactLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function matchProfiles(): HasMany
    {
        return $this->hasMany(TenantMatchProfile::class);
    }

    public function receivedMatchInvitations(): HasMany
    {
        return $this->hasMany(AdMatchInvitation::class, 'tenant_id');
    }

    // -- Helpers -----------------------------------------------

    public function getAvatarUrlAttribute(): ?string
    {
        return StorageUrlHelper::url($this->attributes['avatar'] ?? null);
    }

    public function isVendor(): bool
    {
        return $this->vendorProfile !== null;
    }

    public function hasUnreadNotifications(): bool
    {
        return $this->notifications()->where('is_read', false)->exists();
    }

    public function creditProfile(): HasOne
    {
        return $this->hasOne(UserCreditProfile::class, 'user_id');
    }

    public function creditScoreEvents(): HasMany
    {
        return $this->hasMany(CreditScoreEvent::class, 'user_id');
    }

    public function roomListings(): HasMany
    {
        return $this->hasMany(RoomListing::class, 'host_user_id');
    }

    public function roomApplications(): HasMany
    {
        return $this->hasMany(RoomApplication::class, 'applicant_id');
    }

    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function corporateAccounts(): HasMany
    {
        return $this->hasMany(CorporateAccount::class, 'owner_user_id');
    }

    protected static function booted(): void
    {
        $clearCache = static function (self $user): void {
            CacheVersion::bump('vendors', 'ads', 'home', 'marketplace', 'search');
            Cache::forget("vendor_profile_{$user->id}");
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
