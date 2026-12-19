<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GenderPreference;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Enums\UsageEventType;
use App\Http\Resources\Public\AdDetailResource;
use App\Interfaces\AdRepositoryInterface;
use App\Interfaces\Services\AdServiceInterface;
use App\Models\Ad;
use App\Models\AdFieldValue;
use App\Models\AdImage;
use App\Models\ContactLog;
use App\Models\MarketplaceField;
use App\Models\RoomListing;
use App\Models\UserNotification as Notification;
use App\Models\VendorProfile;
use App\Support\CacheVersion;
use App\Traits\AppliesSmartAdFilters;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AdService implements AdServiceInterface
{
    use AppliesSmartAdFilters;

    public function __construct(
        private AdRepositoryInterface $adRepository
    ) {}

    // تفاصيل الإعلان + الإعلانات المشابهة
    public function show(int $id, ?int $userId, ?string $source = null): array
    {
        $payload = CacheVersion::remember(
            'ads',
            'show',
            ['id' => $id],
            600,
            function () use ($id): array {
                $ad = $this->adRepository->findById($id);

                if (! $ad) {
                    throw new ModelNotFoundException('الإعلان غير موجود');
                }

                return [
                    'ad' => (new AdDetailResource($ad))->resolve(),
                    'similar' => $this->adRepository->getSimilarAds($ad),
                ];
            }
        );

        $this->adRepository->incrementViews($id);
        $ownerId = (int) ($payload['ad']['user_id'] ?? 0);
        if ($ownerId > 0) {
            CacheVersion::bump("dashboard_u{$ownerId}");
        }
        $singlePlayer = app(SinglePlayerService::class);
        $singlePlayer->recordDailyEvent($id, $source, 'views_count');

        $adPayload = $payload['ad'];
        $adPayload['views_count'] = (int) (DB::table('ads')->where('id', $id)->value('views_count') ?? ((int) ($adPayload['views_count'] ?? 0) + 1));

        app(UsageEventService::class)->record(UsageEventType::AdView, [
            'user_id' => $userId,
            'ad_id' => $id,
            'vendor_profile_id' => $adPayload['vendor_profile_id'] ?? ($adPayload['vendor']['id'] ?? null),
            'marketplace_id' => $adPayload['marketplace_id'] ?? ($adPayload['marketplace']['id'] ?? null),
            'area_id' => $adPayload['area_id'] ?? ($adPayload['area']['id'] ?? null),
            'meta' => $source ? ['source' => $singlePlayer->normalizeSource($source)] : [],
        ]);

        $isSaved = false;
        if ($userId) {
            $isSaved = DB::table('saved_ads')
                ->where('user_id', $userId)
                ->where('ad_id', $id)
                ->exists();
        }

        return [
            'ad' => $adPayload,
            'similar' => $payload['similar'],
            'is_saved' => $isSaved,
        ];
    }

    // نشر إعلان جديد
    public function store(array $data, int $userId): array
    {
        $vendor = VendorProfile::query()
            ->where('user_id', $userId)
            ->select(['id', 'user_id'])
            ->first();

        $isRoomRental = ! empty($data['is_room_rental'])
            || (($data['property_type'] ?? null) === PropertyType::Room->value);

        $ad = DB::transaction(function () use ($data, $userId, $vendor, $isRoomRental) {

            $ad = $this->adRepository->create([
                'user_id' => $userId,
                'vendor_profile_id' => $vendor?->id,
                'marketplace_id' => $data['marketplace_id'],
                'category_id' => $data['category_id'],
                'area_id' => $data['area_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'price' => $data['price'],
                'weekly_price' => $data['weekly_price'] ?? null,
                'price_unit' => $data['price_unit'] ?? null,
                'is_for_expats' => $data['is_for_expats'] ?? false,
                'is_for_students' => $data['is_for_students'] ?? false,
                'available_from' => $data['available_from'] ?? null,
                'available_to' => $data['available_to'] ?? null,
                'property_type' => $data['property_type'] ?? ($isRoomRental ? PropertyType::Room->value : null),
                'bedrooms_count' => $data['bedrooms_count'] ?? null,
                'bathrooms_count' => $data['bathrooms_count'] ?? null,
                'area_sqm' => $data['area_sqm'] ?? null,
                'finishing_type' => $data['finishing_type'] ?? null,
                'is_furnished' => (bool) ($data['is_furnished'] ?? false)
                    || $this->isFurnishedFinishing($data['finishing_type'] ?? null),
                'min_rental_months' => $data['min_rental_months'] ?? null,
                'pets_allowed' => $data['pets_allowed'] ?? false,
                'has_parking' => $data['has_parking'] ?? false,
                'is_b2b_ready' => $data['is_b2b_ready'] ?? false,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'address' => $data['address'] ?? null,
                'virtual_tour_url' => $data['virtual_tour_url'] ?? null,
                'status' => 'pending',
                'last_availability_confirmed_at' => now(),
                'expires_at' => now()->addDays(90),
            ]);

            $normalizedFields = $this->normalizeDynamicFields($data['fields'] ?? [], (int) $data['marketplace_id']);
            if ($normalizedFields !== []) {
                AdFieldValue::insert(
                    collect($normalizedFields)->map(fn (string $value, int $fieldId): array => [
                        'ad_id' => $ad->id,
                        'field_id' => $fieldId,
                        'value' => $value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->values()->toArray()
                );
            }

            if (! empty($data['amenities'])) {
                $ad->amenities()->attach($data['amenities']);
            }

            if (! empty($data['images'])) {
                $imageData = [];

                foreach ($data['images'] as $index => $image) {
                    $imageData[] = [
                        'ad_id' => $ad->id,
                        'path' => $image->store('ads', 'public'),
                        'is_main' => $index === 0,
                        'sort_order' => $index,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                AdImage::insert($imageData);
            }

            if ($isRoomRental) {
                $roomMonthlyRent = ! empty($data['room_monthly_rent']) && (float) $data['room_monthly_rent'] > 0
                    ? (float) $data['room_monthly_rent']
                    : (float) $data['price'];

                RoomListing::query()->create([
                    'ad_id' => $ad->id,
                    'host_user_id' => $userId,
                    'room_type' => $data['room_type'] ?? RoomType::PrivateRoom->value,
                    'bed_count' => (int) ($data['bed_count'] ?? 1),
                    'gender_preference' => $data['gender_preference'] ?? GenderPreference::Any->value,
                    'utilities_included' => array_key_exists('utilities_included', $data)
                        ? (bool) $data['utilities_included']
                        : true,
                    'monthly_rent' => $roomMonthlyRent,
                    'is_active' => true,
                ]);
            }

            return $ad;
        });

        $ad->refresh();

        $ad->load([
            'images:id,ad_id,path,is_main,sort_order',
            'area:id,name,city_id',
            'area.city:id,name',
            'category:id,name,slug,parent_id',
            'category.parent:id,name,slug',
            'marketplace:id,name,slug',
            'amenities:id,name,icon',
            'fieldValues.field:id,key,name,type',
            'roomListing:id,ad_id,room_type,bed_count,gender_preference,utilities_included,monthly_rent,is_active',
            'vendorProfile:id,user_id,display_name,company_name,whatsapp,work_phone,avg_rating,reviews_count,is_verified,vendor_type,advertiser_role,is_direct_owner_verified,verification_level',
            'vendorProfile.user:id,name,avatar',
        ]);

        // Images automatically transform via AdImage URL accessor

        if ($ad->status === 'pending') {
            try {
                NotificationService::notifyNewAdPending(
                    (string) $ad->title,
                    (int) $ad->id,
                    (string) ($ad->vendorProfile?->display_name ?: $ad->vendorProfile?->user?->name ?: 'معلن')
                );
            } catch (\Throwable) {
                // Ignore admin bell notification failure
            }
        }

        return [
            'ad' => $ad,
            'similar' => [],
            'is_saved' => false,
        ];
    }

    // تعديل إعلان
    public function update(int $id, array $data, int $userId): object
    {
        $ad = Ad::with('roomListing')->findOrFail($id);

        if ((int) $ad->user_id !== $userId) {
            throw new \Exception('غير مصرح', 403);
        }

        DB::transaction(function () use ($ad, $data): void {
            $updatePayload = collect($data)->only([
                'title',
                'description',
                'price',
                'weekly_price',
                'price_unit',
                'area_id',
                'is_for_expats',
                'is_for_students',
                'available_from',
                'available_to',
                'property_type',
                'bedrooms_count',
                'bathrooms_count',
                'area_sqm',
                'finishing_type',
                'is_furnished',
                'min_rental_months',
                'pets_allowed',
                'has_parking',
                'is_b2b_ready',
                'latitude',
                'longitude',
                'address',
                'virtual_tour_url',
            ])->toArray();

            if ($this->isFurnishedFinishing($updatePayload['finishing_type'] ?? null)) {
                $updatePayload['is_furnished'] = true;
            }

            $hasRoomToggle = array_key_exists('is_room_rental', $data);
            if ($hasRoomToggle && ! empty($data['is_room_rental']) && empty($updatePayload['property_type']) && empty($ad->property_type)) {
                $updatePayload['property_type'] = PropertyType::Room->value;
            }

            $hasScalarChanges = $this->hasAdScalarChanges($ad, $updatePayload);

            $normalizedFields = $this->normalizeDynamicFields($data['fields'] ?? [], (int) $ad->marketplace_id);
            $hasFieldChanges = false;
            if ($normalizedFields !== []) {
                $existingFields = AdFieldValue::query()
                    ->where('ad_id', $ad->id)
                    ->pluck('value', 'field_id')
                    ->all();

                foreach ($normalizedFields as $fieldId => $value) {
                    if (! array_key_exists($fieldId, $existingFields) || (string) $existingFields[$fieldId] !== (string) $value) {
                        $hasFieldChanges = true;
                    }
                    AdFieldValue::updateOrCreate(
                        ['ad_id' => $ad->id, 'field_id' => $fieldId],
                        ['value' => $value]
                    );
                }
            }

            $hasAmenityChanges = false;
            if (isset($data['amenities'])) {
                $incomingAmenities = array_values(array_unique(array_map('intval', (array) $data['amenities'])));
                sort($incomingAmenities);
                $existingAmenities = $ad->amenities()->pluck('amenities.id')->map(static fn ($v): int => (int) $v)->all();
                sort($existingAmenities);

                if ($incomingAmenities !== $existingAmenities) {
                    $hasAmenityChanges = true;
                    $ad->amenities()->sync($data['amenities']);
                }
            }

            $roomConfig = $hasRoomToggle ? [
                'is_room_rental' => (bool) $data['is_room_rental'],
                'room_type' => $data['room_type'] ?? RoomType::PrivateRoom->value,
                'room_monthly_rent' => $data['room_monthly_rent'] ?? null,
                'bed_count' => (int) ($data['bed_count'] ?? 1),
                'gender_preference' => $data['gender_preference'] ?? GenderPreference::Any->value,
                'utilities_included' => (bool) ($data['utilities_included'] ?? true),
            ] : [];
            $expectedRoomRent = ! empty($roomConfig['room_monthly_rent']) && (float) $roomConfig['room_monthly_rent'] > 0
                ? (float) $roomConfig['room_monthly_rent']
                : ($updatePayload['price'] ?? $ad->price);
            $hasRoomChanges = $hasRoomToggle && $this->hasRoomListingChanges($ad, $roomConfig, $expectedRoomRent);

            $hasChanges = $hasScalarChanges || $hasFieldChanges || $hasAmenityChanges || $hasRoomChanges;

            if ($hasChanges) {
                $ad->update([
                    ...$updatePayload,
                    'status' => 'pending', // يرجع للمراجعة فقط عند وجود تعديل فعلي
                ]);
            }

            if ($hasRoomChanges) {
                app(RoomRentalService::class)->syncFromAdminForm($ad->fresh(), $roomConfig);
            }
        });

        return $ad->fresh(['roomListing:id,ad_id,room_type,bed_count,gender_preference,utilities_included,monthly_rent,is_active']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hasAdScalarChanges(Ad $ad, array $payload): bool
    {
        $floatKeys = ['price', 'weekly_price', 'latitude', 'longitude'];
        $intKeys = ['area_id', 'bedrooms_count', 'bathrooms_count', 'area_sqm', 'min_rental_months'];
        $boolKeys = ['is_for_expats', 'is_for_students', 'is_furnished', 'pets_allowed', 'has_parking', 'is_b2b_ready'];
        $dateKeys = ['available_from', 'available_to'];

        foreach ($payload as $key => $newVal) {
            $oldVal = $ad->getAttribute($key);

            if (in_array($key, $floatKeys, true)) {
                $oldEmpty = $oldVal === null || $oldVal === '';
                $newEmpty = $newVal === null || $newVal === '';
                if ($oldEmpty && $newEmpty) {
                    continue;
                }
                if ($oldEmpty !== $newEmpty || abs((float) $oldVal - (float) $newVal) > 0.00001) {
                    return true;
                }

                continue;
            }

            if (in_array($key, $intKeys, true)) {
                $oldEmpty = $oldVal === null || $oldVal === '';
                $newEmpty = $newVal === null || $newVal === '';
                if ($oldEmpty && $newEmpty) {
                    continue;
                }
                if ($oldEmpty !== $newEmpty || (int) $oldVal !== (int) $newVal) {
                    return true;
                }

                continue;
            }

            if (in_array($key, $boolKeys, true)) {
                if ((bool) $oldVal !== (bool) $newVal) {
                    return true;
                }

                continue;
            }

            if (in_array($key, $dateKeys, true)) {
                $oldDate = $oldVal instanceof Carbon ? $oldVal->toDateString() : ($oldVal ? Carbon::parse((string) $oldVal)->toDateString() : null);
                $newDate = $newVal ? Carbon::parse((string) $newVal)->toDateString() : null;
                if ($oldDate !== $newDate) {
                    return true;
                }

                continue;
            }

            $oldStr = $oldVal === null ? null : (string) $oldVal;
            $newStr = $newVal === null ? null : (string) $newVal;
            if ($oldStr !== $newStr) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $roomConfig
     */
    private function hasRoomListingChanges(Ad $ad, array $roomConfig, mixed $price): bool
    {
        $existing = $ad->roomListing;
        $incomingActive = (bool) ($roomConfig['is_room_rental'] ?? false);
        $currentActive = (bool) ($existing?->is_active);

        if ($incomingActive !== $currentActive) {
            return true;
        }

        if (! $incomingActive || ! $existing) {
            return false;
        }

        $currentType = $existing->room_type instanceof \BackedEnum ? $existing->room_type->value : (string) $existing->room_type;
        $currentGender = $existing->gender_preference instanceof \BackedEnum ? $existing->gender_preference->value : (string) $existing->gender_preference;

        return $currentType !== (string) $roomConfig['room_type']
            || (int) $existing->bed_count !== (int) $roomConfig['bed_count']
            || $currentGender !== (string) $roomConfig['gender_preference']
            || (bool) $existing->utilities_included !== (bool) $roomConfig['utilities_included']
            || abs((float) $existing->monthly_rent - (float) $price) > 0.00001;
    }

    private function isFurnishedFinishing(?string $finishingType): bool
    {
        return in_array($finishingType, ['furnished', 'furnished_modern', 'furnished_classic'], true);
    }

    // تأكيد توفر الإعلان الدوري وإعادة تفعيله إن كان مخفياً تلقائياً
    public function confirmAvailability(int $adId, int $userId): Ad
    {
        $ad = Ad::findOrFail($adId);

        if ((int) $ad->user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح بتأكيد توفر هذا الإعلان');
        }

        $now = now();
        $updates = [
            'last_availability_confirmed_at' => $now,
            'availability_updated_at' => $now,
            'availability_prompted_at' => null,
        ];

        $canRestore = $ad->auto_hidden_at !== null
            && $ad->status === 'expired'
            && ($ad->expires_at === null || $ad->expires_at->isFuture());

        if ($canRestore) {
            $updates['status'] = 'active';
            $updates['auto_hidden_at'] = null;
        }

        Ad::withoutEvents(static fn () => $ad->update($updates));

        CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');

        return $ad->fresh();
    }

    // تجديد مدة الإعلان لمدة 90 يوماً وإعادة تفعيله إذا كان منتهياً
    public function renew(int $adId, int $userId): Ad
    {
        $ad = Ad::findOrFail($adId);

        if ((int) $ad->user_id !== $userId) {
            throw new \Exception('غير مصرح بتجديد هذا الإعلان', 403);
        }

        $now = now();
        $updates = [
            'expires_at' => $now->copy()->addDays(90),
            'last_availability_confirmed_at' => $now,
            'availability_updated_at' => $now,
            'availability_prompted_at' => null,
            'auto_hidden_at' => null,
        ];

        if ($ad->status === 'expired') {
            $updates['status'] = 'active';
        }

        $ad->update($updates);

        return $ad->fresh();
    }

    // حذف إعلان
    public function destroy(int $id, int $userId): void
    {
        $ad = Ad::findOrFail($id);

        if ((int) $ad->user_id !== $userId) {
            throw new \Exception('غير مصرح', 403);
        }

        $ad->delete();
    }

    // تسجيل تواصل + إرجاع بيانات الاتصال
    public function contact(int $adId, string $type, ?int $userId, string $ip, ?string $message = null, bool $wantsWhatsappReply = false, ?string $source = null): array
    {
        $ad = Ad::where('status', 'active')->findOrFail($adId);

        ContactLog::create([
            'ad_id' => $adId,
            'user_id' => $userId,
            'contact_type' => $type,
            'message' => $message,
            'wants_whatsapp_reply' => $wantsWhatsappReply,
            'ip_address' => $ip,
        ]);

        $this->adRepository->incrementContacts($adId);
        if ($ad->user_id) {
            CacheVersion::bump("dashboard_u{$ad->user_id}");
        }

        $metric = match ($type) {
            'whatsapp' => 'whatsapp_clicks',
            'phone' => 'phone_clicks',
            default => 'inquiries_count',
        };
        $singlePlayer = app(SinglePlayerService::class);
        $singlePlayer->recordDailyEvent($adId, $source, $metric);

        $usageEvent = match ($type) {
            'whatsapp' => UsageEventType::WhatsappClick,
            'phone' => UsageEventType::PhoneClick,
            default => UsageEventType::InquirySent,
        };
        app(UsageEventService::class)->record($usageEvent, [
            'user_id' => $userId,
            'ad_id' => $adId,
            'vendor_profile_id' => $ad->vendor_profile_id,
            'marketplace_id' => $ad->marketplace_id,
            'area_id' => $ad->area_id,
            'ip' => $ip,
            'meta' => $source ? ['source' => $singlePlayer->normalizeSource($source)] : [],
        ]);

        // notification لصاحب الإعلان لو مش هو اللي بيتواصل
        if ($userId && (int) $ad->user_id !== $userId) {
            $sender = DB::table('users')->where('id', $userId)->select('name')->first();
            $senderName = $sender?->name ?? 'مستخدم';

            if ($type === 'inquiry') {
                $truncatedMessage = mb_strlen($message) > 50 ? mb_substr($message, 0, 47).'...' : $message;
                $title = 'استفسار جديد على إعلانك';
                $body = "{$senderName}: \"{$truncatedMessage}\"";
            } else {
                $title = 'تواصل معك شخص جديد';
                $body = "على إعلان \"{$ad->title}\"";
            }

            Notification::create([
                'user_id' => $ad->user_id,
                'type' => 'new_contact',
                'title' => $title,
                'body' => $body,
                'data' => json_encode([
                    'ad_id' => $adId,
                    'contact_type' => $type,
                    'message' => $message,
                    'wants_whatsapp_reply' => $wantsWhatsappReply,
                ]),
            ]);
        }

        // رجع بيانات الاتصال
        $vendor = DB::table('vendor_profiles')
            ->where('id', $ad->vendor_profile_id)
            ->select(['whatsapp', 'work_phone'])
            ->first();

        // إذا ما كانش في work_phone، خد رقم الهاتف من اليوزر
        $phone = $vendor?->work_phone;
        if (! $phone) {
            $user = DB::table('users')->where('id', $ad->user_id)->select('phone')->first();
            $phone = $user?->phone;
        }

        return [
            'whatsapp' => $vendor?->whatsapp,
            'phone' => $phone,
        ];
    }

    // حفظ / إلغاء حفظ الإعلان
    public function toggleSave(int $adId, int $userId): array
    {
        Ad::query()->select(['id'])->findOrFail($adId);

        $exists = DB::table('saved_ads')
            ->where('user_id', $userId)
            ->where('ad_id', $adId)
            ->exists();

        if ($exists) {
            DB::table('saved_ads')
                ->where('user_id', $userId)
                ->where('ad_id', $adId)
                ->delete();

            Cache::forget("user:{$userId}:saved_ids");

            return ['saved' => false, 'message' => 'تم الحذف من المفضلة'];
        }

        DB::table('saved_ads')->insert([
            'user_id' => $userId,
            'ad_id' => $adId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget("user:{$userId}:saved_ids");

        return ['saved' => true, 'message' => 'تم الحفظ في المفضلة'];
    }

    // معرّفات الإعلانات المحفوظة للمستخدم (مخزنة في كاش خاص بالمستخدم)
    public function getSavedIds(int $userId): array
    {
        return Cache::remember(
            "user:{$userId}:saved_ids",
            300,
            static fn (): array => DB::table('saved_ads')
                ->join('ads', 'saved_ads.ad_id', '=', 'ads.id')
                ->where('saved_ads.user_id', $userId)
                ->whereNull('ads.deleted_at')
                ->pluck('saved_ads.ad_id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all()
        );
    }

    // الإعلانات المحفوظة — JOIN مع كامل مواصفات الكارت
    public function getSaved(int $userId): object
    {
        $result = $this->baseAdCardQuery(withCategory: true, withMarketplace: true)
            ->join('saved_ads', function ($join) use ($userId): void {
                $join->on('saved_ads.ad_id', '=', 'ads.id')
                    ->where('saved_ads.user_id', '=', $userId);
            })
            ->addSelect('saved_ads.created_at as saved_at')
            ->orderByDesc('saved_ads.created_at')
            ->paginate(12);

        collect($result->items())->transform(function ($item) {
            $normalized = $this->normalizeAdCardItem($item);
            $normalized->is_saved = true;

            return $normalized;
        });

        return $result;
    }

    /**
     * Fetch cached paginated featured ads with normalized price sorting.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getFeaturedAds(array $filters): LengthAwarePaginator
    {
        $marketplaceId = ! empty($filters['marketplace_id']) ? (int) $filters['marketplace_id'] : null;
        $cityId = ! empty($filters['city_id']) ? (int) $filters['city_id'] : null;
        $sort = (string) ($filters['sort'] ?? 'latest');
        $page = max(1, (int) ($filters['page'] ?? 1));

        $result = CacheVersion::remember(
            'ads',
            'featured_ads',
            [
                'marketplace_id' => $marketplaceId,
                'city_id' => $cityId,
                'sort' => $sort,
                'page' => $page,
            ],
            600,
            function () use ($marketplaceId, $cityId, $sort, $page): LengthAwarePaginator {
                $query = $this->baseAdCardQuery(withCategory: true, withMarketplace: true)
                    ->addSelect('ads.featured_until')
                    ->where('ads.is_featured', true)
                    ->where(static function ($q): void {
                        $q->whereNull('ads.featured_until')
                            ->orWhere('ads.featured_until', '>', now());
                    });

                if ($marketplaceId) {
                    $query->where('ads.marketplace_id', $marketplaceId);
                }

                if ($cityId) {
                    $query->where('cities.id', $cityId);
                }

                $this->applySmartSorting($query, $sort);

                return $query->paginate(20, ['*'], 'page', $page);
            }
        );

        collect($result->items())->transform(fn ($item) => $this->normalizeAdCardItem($item));

        return $result;
    }

    /**
     * Resolve submitted dynamic field entries (by numeric field ID or string field key)
     * into valid [field_id => string value] pairs belonging to the target marketplace.
     *
     * @param  array<mixed, mixed>  $rawFields
     * @return array<int, string>
     */
    private function normalizeDynamicFields(array $rawFields, int $marketplaceId): array
    {
        if ($rawFields === [] || $marketplaceId <= 0) {
            return [];
        }

        $marketplaceFields = MarketplaceField::query()
            ->where('marketplace_id', $marketplaceId)
            ->select(['id', 'key'])
            ->get();

        $validIds = $marketplaceFields->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $keyToId = $marketplaceFields
            ->mapWithKeys(static fn (MarketplaceField $f): array => [(string) $f->key => (int) $f->id])
            ->all();

        $normalized = [];
        foreach ($rawFields as $rawKey => $rawValue) {
            if ($rawValue === null || (is_string($rawValue) && trim($rawValue) === '')) {
                continue;
            }

            $resolvedId = null;
            if (is_int($rawKey) || ctype_digit((string) $rawKey)) {
                $candidateId = (int) $rawKey;
                if (in_array($candidateId, $validIds, true)) {
                    $resolvedId = $candidateId;
                }
            } elseif (isset($keyToId[(string) $rawKey])) {
                $resolvedId = $keyToId[(string) $rawKey];
            }

            if ($resolvedId !== null) {
                $normalized[$resolvedId] = is_array($rawValue) ? json_encode($rawValue, JSON_UNESCAPED_UNICODE) : (string) $rawValue;
            }
        }

        return $normalized;
    }
}
