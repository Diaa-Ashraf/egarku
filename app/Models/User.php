<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\UserNotification as Notification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $guard_name = 'web';

    public $timestamps = true;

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
        ];
    }

    protected $appends = ['avatar_url'];

    // ── Relations ────────────────────────────────────────────

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function vendorProfile()
    {
        return $this->hasOne(VendorProfile::class);
    }

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    public function savedAds()
    {
        return $this->belongsToMany(Ad::class, 'saved_ads')->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function contactLogs()
    {
        return $this->hasMany(ContactLog::class);
    }

    public function notifications()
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

    // ── Helpers ───────────────────────────────────────────────

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar) {
            return null;
        }
        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }
        // المسار مخزن كاملاً مع storage/، يحول للـ URL
        $path = str_replace('storage/', '', $this->avatar);

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }

    public function isVendor(): bool
    {
        return $this->vendorProfile !== null;
    }

    public function hasUnreadNotifications(): bool
    {
        return $this->notifications()->where('is_read', false)->exists();
    }

    public function creditProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(UserCreditProfile::class, 'user_id');
    }

    public function creditScoreEvents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CreditScoreEvent::class, 'user_id');
    }

    public function roomListings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RoomListing::class, 'host_user_id');
    }

    public function roomApplications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RoomApplication::class, 'applicant_id');
    }

    public function receivedReviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function corporateAccounts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CorporateAccount::class, 'owner_user_id');
    }

    protected static function booted(): void
    {
        $clearCache = function (User $user) {
            \Illuminate\Support\Facades\Cache::forget("vendor_profile_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget('featured_partners_home');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
