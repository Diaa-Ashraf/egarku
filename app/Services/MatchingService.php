<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FinishingType;
use App\Enums\MatchInvitationStatus;
use App\Enums\PropertyType;
use App\Helpers\StorageUrlHelper;
use App\Models\Ad;
use App\Models\AdMatchInvitation;
use App\Models\Area;
use App\Models\City;
use App\Models\TenantMatchProfile;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Support\CacheVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MatchingService
{
    /**
     * @return array{score: int, matched_reasons: array<int, string>, unmatched_reasons: array<int, string>}
     */
    public function scoreAdAgainstProfile(Ad $ad, TenantMatchProfile $profile): array
    {
        $score = 0;
        $matched = [];
        $unmatched = [];

        // 1. Budget (25 pts) - normalize ad price unit to profile's unit
        $score += $this->scoreBudget((float) $ad->price, $ad->price_unit, $profile, $matched, $unmatched);

        // 2. Location (25 pts)
        $score += $this->scoreLocation($ad, $profile, $matched, $unmatched);

        // 3. Rooms & Property Type (15 pts = 8 + 7)
        $score += $this->scoreBedroomsAndType($ad, $profile, $matched);

        // 4. Move-in Date (10 pts)
        $score += $this->scoreMoveInDate($ad, $profile, $matched, $unmatched);

        // 5. Finishing & Furnishing (10 pts = 5 + 5)
        $score += $this->scoreFinishingAndFurnishing($ad, $profile, $matched);

        // 6. Pets + Parking + Rental Duration (15 pts = 5 + 5 + 5)
        $score += $this->scoreAmenitiesAndDuration($ad, $profile, $matched, $unmatched);

        return [
            'score' => min(100, max(0, $score)),
            'matched_reasons' => $matched,
            'unmatched_reasons' => $unmatched,
        ];
    }

    public function listProfilesForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return TenantMatchProfile::query()
            ->where('user_id', $userId)
            ->select([
                'id',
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
                'created_at',
            ])
            ->with(['city:id,name', 'marketplace:id,name,slug'])
            ->latest()
            ->paginate($perPage);
    }

    public function getProfileForUser(int $profileId, int $userId): TenantMatchProfile
    {
        $profile = TenantMatchProfile::with(['city:id,name', 'marketplace:id,name,slug'])->findOrFail($profileId);

        if ($profile->user_id !== $userId) {
            throw new \Exception('غير مصرح بالوصول إلى ملف التطابق هذا', 403);
        }

        return $profile;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProfile(array $data, int $userId): TenantMatchProfile
    {
        $payload = $this->sanitizeNonNullableDefaults($data);

        $profile = TenantMatchProfile::create([
            'price_unit' => 'monthly',
            'direct_owner_only' => false,
            'is_for_students' => false,
            'is_for_expats' => false,
            'min_match_score' => 75,
            'notify_instant' => true,
            'is_active' => true,
            ...$payload,
            'user_id' => $userId,
            'notify_channels' => $payload['notify_channels'] ?? ['in_app'],
        ]);

        return $profile->fresh(['city:id,name', 'marketplace:id,name,slug']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(int $profileId, array $data, int $userId): TenantMatchProfile
    {
        $profile = TenantMatchProfile::findOrFail($profileId);

        if ($profile->user_id !== $userId) {
            throw new \Exception('غير مصرح بتعديل ملف التطابق هذا', 403);
        }

        $profile->update($this->sanitizeNonNullableDefaults($data));

        return $profile->fresh(['city:id,name', 'marketplace:id,name,slug']);
    }

    public function deleteProfile(int $profileId, int $userId): void
    {
        $profile = TenantMatchProfile::findOrFail($profileId);

        if ($profile->user_id !== $userId) {
            throw new \Exception('غير مصرح بحذف ملف التطابق هذا', 403);
        }

        $profile->delete();
    }

    /**
     * @return array{profile: TenantMatchProfile, matches: array<int, array<string, mixed>>}
     */
    public function getTopMatchesForProfile(int $profileId, int $userId, ?int $limit = null): array
    {
        $profile = $this->getProfileForUser($profileId, $userId);
        $topLimit = min(20, max(1, $limit ?? 10));

        $query = Ad::query()
            ->active()
            ->available()
            ->where('user_id', '!=', $userId)
            ->select([
                'id',
                'user_id',
                'vendor_profile_id',
                'marketplace_id',
                'category_id',
                'area_id',
                'title',
                'share_slug',
                'price',
                'price_unit',
                'is_featured',
                'is_for_expats',
                'is_for_students',
                'property_type',
                'bedrooms_count',
                'bathrooms_count',
                'area_sqm',
                'finishing_type',
                'is_furnished',
                'available_from',
                'min_rental_months',
                'pets_allowed',
                'has_parking',
                'ownership_verified',
                'created_at',
            ])
            ->with([
                'area:id,name,city_id',
                'area.city:id,name',
                'mainImage:id,ad_id,path',
                'category:id,name',
                'vendorProfile:id,display_name,is_verified,is_direct_owner_verified,advertiser_role',
                'vendorProfile.activeSubscription.plan:id,priority_matching_boost',
            ]);

        if ($profile->marketplace_id) {
            $query->where('marketplace_id', $profile->marketplace_id);
        }

        if ($profile->city_id && empty($profile->preferred_area_ids)) {
            $query->whereHas('area', static fn ($q) => $q->where('city_id', $profile->city_id));
        }

        if ($profile->direct_owner_only) {
            $query->directOwnerOnly();
        }

        if ($profile->is_for_students) {
            $query->where('is_for_students', true);
        }

        if ($profile->is_for_expats) {
            $query->where('is_for_expats', true);
        }

        $candidates = $query->limit(250)->get();

        $scored = $candidates
            ->filter(function (Ad $ad) use ($profile): bool {
                if ($profile->budget_max === null || (float) $profile->budget_max <= 0) {
                    return true;
                }

                $normalizedPrice = $this->normalizePriceToUnit(
                    (float) $ad->price,
                    $ad->price_unit,
                    $profile->price_unit ?? 'monthly'
                );

                // Exclude units exceeding 2x the user's max budget (e.g. daily chalets normalized monthly)
                return $normalizedPrice <= ((float) $profile->budget_max * 2.0);
            })
            ->map(function (Ad $ad) use ($profile): array {
                $evaluation = $this->scoreAdAgainstProfile($ad, $profile);
                $boost = (int) ($ad->vendorProfile?->activeSubscription?->plan?->priority_matching_boost ?? 0);

                return [
                    'ad' => [
                        'id' => $ad->id,
                        'title' => $ad->title,
                        'share_slug' => $ad->share_slug,
                        'price' => (float) $ad->price,
                        'price_unit' => $ad->price_unit,
                        'is_featured' => (bool) $ad->is_featured,
                        'property_type' => $ad->property_type,
                        'bedrooms_count' => $ad->bedrooms_count,
                        'bathrooms_count' => $ad->bathrooms_count,
                        'area_sqm' => $ad->area_sqm,
                        'finishing_type' => $ad->finishing_type,
                        'is_furnished' => (bool) $ad->is_furnished,
                        'available_from' => $ad->available_from?->format('Y-m-d'),
                        'pets_allowed' => (bool) $ad->pets_allowed,
                        'has_parking' => (bool) $ad->has_parking,
                        'ownership_verified' => (bool) ($ad->ownership_verified || $ad->vendorProfile?->is_direct_owner_verified),
                        'area_name' => $ad->area?->name,
                        'city_name' => $ad->area?->city?->name,
                        'category_name' => $ad->category?->name,
                        'main_image' => StorageUrlHelper::url($ad->mainImage?->path),
                    ],
                    'match_score' => $evaluation['score'],
                    'matched_reasons' => $evaluation['matched_reasons'],
                    'unmatched_reasons' => $evaluation['unmatched_reasons'],
                    '_sort_boost' => $boost,
                    '_sort_featured' => (int) $ad->is_featured,
                    '_sort_created' => $ad->created_at?->getTimestamp() ?? 0,
                ];
            })
            ->sort(static function (array $a, array $b): int {
                return [$b['match_score'], $b['_sort_boost'], $b['_sort_featured'], $b['_sort_created']]
                    <=> [$a['match_score'], $a['_sort_boost'], $a['_sort_featured'], $a['_sort_created']];
            })
            ->take($topLimit)
            ->map(static function (array $item): array {
                unset($item['_sort_boost'], $item['_sort_featured'], $item['_sort_created']);

                return $item;
            })
            ->values()
            ->all();

        return [
            'profile' => $profile,
            'matches' => $scored,
        ];
    }

    /**
     * @return array{
     *     parsed_criteria: array<string, mixed>,
     *     matched_city: array{id: int, name: string}|null,
     *     matched_areas: array<int, array{id: int, city_id: int, name: string}>,
     *     source: string
     * }
     */
    public function parseNaturalPrompt(string $prompt): array
    {
        $normalized = $this->normalizeArabic($prompt);

        $criteria = [
            'city_id' => null,
            'preferred_area_ids' => [],
            'budget_min' => null,
            'budget_max' => null,
            'price_unit' => 'monthly',
            'bedrooms_min' => null,
            'bedrooms_max' => null,
            'property_types' => [],
            'finishing_types' => [],
            'is_furnished' => null,
            'rental_duration_months' => null,
            'pets_required' => null,
            'parking_required' => null,
            'direct_owner_only' => false,
            'is_for_students' => false,
            'is_for_expats' => false,
        ];

        // 1. Match areas & cities from cached lookup tables using two-pass priority (full name first, unique first-token fallback only)
        $areas = CacheVersion::remember(
            'locations',
            'all_areas_lookup',
            [],
            86400,
            static fn () => Area::query()->select(['id', 'city_id', 'name'])->get()
        );
        $matchedAreaModels = $this->matchLocationsFromPrompt($normalized, $areas);
        $matchedAreas = [];
        foreach ($matchedAreaModels as $area) {
            $matchedAreas[] = ['id' => $area->id, 'city_id' => $area->city_id, 'name' => $area->name];
            $criteria['preferred_area_ids'][] = $area->id;
            $criteria['city_id'] ??= $area->city_id;
        }

        $matchedCity = null;
        $cities = CacheVersion::remember(
            'locations',
            'all_cities_lookup',
            [],
            86400,
            static fn () => City::query()->select(['id', 'name'])->get()
        );
        $matchedCityModels = $this->matchLocationsFromPrompt($normalized, $cities);
        if ($matchedCityModels !== []) {
            $city = $matchedCityModels[0];
            $matchedCity = ['id' => $city->id, 'name' => $city->name];
            $criteria['city_id'] = $city->id;
        }
        if ($matchedCity === null && $criteria['city_id'] !== null) {
            $city = $cities->firstWhere('id', $criteria['city_id']);
            if ($city) {
                $matchedCity = ['id' => $city->id, 'name' => $city->name];
            }
        }

        // 2. Budget extraction (ranges like 15-20 الف / من 15 الى 20 الف / 15000-20000 or single)
        if (preg_match('/(?:من\s*)?(\d+(?:[.,]\d+)?)\s*(?:-|–|الى|لـ|ل)\s*(\d+(?:[.,]\d+)?)\s*(الف|الاف|الآف)?/u', $normalized, $m)) {
            $min = (float) str_replace(',', '', $m[1]);
            $max = (float) str_replace(',', '', $m[2]);
            $hasThousandWord = ! empty($m[3]) || str_contains($normalized, 'الف') || str_contains($normalized, 'الاف');
            if ($hasThousandWord && $min < 500 && $max < 500) {
                $min *= 1000;
                $max *= 1000;
            }
            $criteria['budget_min'] = min($min, $max);
            $criteria['budget_max'] = max($min, $max);
        } elseif (preg_match('/(?:ميزانيه|سعر|حد اقصي|بحد اقصي|حوالي|تحت|اقل من)\s*(\d+(?:[.,]\d+)?)\s*(الف|الاف)?/u', $normalized, $m)) {
            $val = (float) str_replace(',', '', $m[1]);
            if ((! empty($m[2]) || str_contains($normalized, 'الف')) && $val < 500) {
                $val *= 1000;
            }
            $criteria['budget_max'] = $val;
        }

        // 3. Bedrooms
        if (preg_match('/(\d+)\s*(?:غرف|غرفه|اوض|اوضه)/u', $normalized, $m)) {
            $rooms = (int) $m[1];
            $criteria['bedrooms_min'] = $rooms;
            $criteria['bedrooms_max'] = $rooms;
        } elseif (str_contains($normalized, 'غرفتين') || str_contains($normalized, 'اوضتين')) {
            $criteria['bedrooms_min'] = 2;
            $criteria['bedrooms_max'] = 2;
        } elseif (str_contains($normalized, 'استوديو')) {
            $criteria['bedrooms_min'] = 1;
            $criteria['bedrooms_max'] = 1;
            $criteria['property_types'][] = PropertyType::Studio->value;
        }

        // 4. Property types
        $propertyMap = [
            'شقه' => PropertyType::Apartment->value,
            'فيلا' => PropertyType::Villa->value,
            'دوبلكس' => PropertyType::Duplex->value,
            'غرفه' => PropertyType::Room->value,
            'شاليه' => PropertyType::Chalet->value,
            'مكتب' => PropertyType::Office->value,
            'محل' => PropertyType::Shop->value,
        ];
        foreach ($propertyMap as $word => $typeValue) {
            if (str_contains($normalized, $word) && ! in_array($typeValue, $criteria['property_types'], true)) {
                $criteria['property_types'][] = $typeValue;
            }
        }

        // 5. Furnished & Finishing
        $unfurnishedTerms = ['غير مفروش', 'مش مفروش', 'بدون فرش', 'من غير فرش', 'فاضيه', 'فاضي', 'خاليه', 'خالي'];
        $isExplicitlyUnfurnished = false;
        foreach ($unfurnishedTerms as $term) {
            if (str_contains($normalized, $term)) {
                $isExplicitlyUnfurnished = true;
                break;
            }
        }

        if ($isExplicitlyUnfurnished) {
            $criteria['is_furnished'] = false;
        } elseif (preg_match('/(?:^|[^\p{L}\p{N}])(?:مفروش|مفروشه|مفروشين)(?:$|[^\p{L}\p{N}])/u', $normalized)) {
            $criteria['is_furnished'] = true;
        }

        if (str_contains($normalized, 'سوبر لوكس')) {
            $criteria['finishing_types'][] = FinishingType::SuperLux->value;
        } elseif (str_contains($normalized, 'نصف تشطيب') || str_contains($normalized, 'نص تشطيب')) {
            $criteria['finishing_types'][] = FinishingType::SemiFinished->value;
        } elseif (str_contains($normalized, 'لوكس')) {
            $criteria['finishing_types'][] = FinishingType::Lux->value;
        }

        // 6. Parking, pets, owner, students, expats, duration
        if (str_contains($normalized, 'موقف') || str_contains($normalized, 'جراج') || str_contains($normalized, 'باركنج')) {
            $criteria['parking_required'] = true;
        }
        if (str_contains($normalized, 'حيوانات') || str_contains($normalized, 'قطط') || str_contains($normalized, 'كلاب')) {
            $criteria['pets_required'] = true;
        }
        if (str_contains($normalized, 'مالك مباشر') || str_contains($normalized, 'من المالك') || str_contains($normalized, 'بدون وسيط')) {
            $criteria['direct_owner_only'] = true;
        }
        if (str_contains($normalized, 'طلاب') || str_contains($normalized, 'طلبه') || str_contains($normalized, 'طالب')) {
            $criteria['is_for_students'] = true;
        }
        if (str_contains($normalized, 'مغتربين') || str_contains($normalized, 'مغترب')) {
            $criteria['is_for_expats'] = true;
        }

        if (preg_match('/(\d+)\s*(?:شهر|شهور|اشهر)/u', $normalized, $m)) {
            $criteria['rental_duration_months'] = (int) $m[1];
        } elseif (str_contains($normalized, 'سنه') || str_contains($normalized, 'سنوي')) {
            $criteria['rental_duration_months'] = 12;
        }

        if (str_contains($normalized, 'يومي') || str_contains($normalized, 'في اليوم') || str_contains($normalized, 'باليوم')) {
            $criteria['price_unit'] = 'daily';
        } elseif (str_contains($normalized, 'اسبوعي') || str_contains($normalized, 'في الاسبوع') || str_contains($normalized, 'بالاسبوع')) {
            $criteria['price_unit'] = 'weekly';
        } elseif (str_contains($normalized, 'شهري') || str_contains($normalized, 'في الشهر') || str_contains($normalized, 'بالشهر')) {
            $criteria['price_unit'] = 'monthly';
        } elseif (str_contains($normalized, 'سنوي') || str_contains($normalized, 'في السنه') || str_contains($normalized, 'بالسنه')) {
            $criteria['price_unit'] = 'yearly';
        }

        return [
            'parsed_criteria' => $criteria,
            'matched_city' => $matchedCity,
            'matched_areas' => $matchedAreas,
            'source' => 'rule_parser',
        ];
    }

    /**
     * @return array{ad_id: int, matching_tenants: array<int, array<string, mixed>>}
     */
    public function getMatchingTenantsForAd(int $adId, int $landlordId, int $minScore = 70, int $limit = 20): array
    {
        $ad = Ad::with(['area:id,name,city_id', 'vendorProfile:id,is_direct_owner_verified'])->findOrFail($adId);

        if ($ad->user_id !== $landlordId) {
            throw new \Exception('غير مصرح بعرض طلبات المستأجرين لهذا الإعلان', 403);
        }

        $profilesQuery = TenantMatchProfile::query()
            ->active()
            ->where('user_id', '!=', $landlordId)
            ->with('user:id,name')
            ->select([
                'id',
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
            ]);

        if ($ad->marketplace_id) {
            $profilesQuery->where(static function ($q) use ($ad): void {
                $q->whereNull('marketplace_id')->orWhere('marketplace_id', $ad->marketplace_id);
            });
        }

        if ($ad->area?->city_id) {
            $cityId = $ad->area->city_id;
            $profilesQuery->where(static function ($q) use ($cityId): void {
                $q->whereNull('city_id')->orWhere('city_id', $cityId);
            });
        }

        $profiles = $profilesQuery->limit(250)->get();

        $invitationsByProfile = AdMatchInvitation::query()
            ->where('ad_id', $adId)
            ->select(['match_profile_id', 'status', 'message'])
            ->get()
            ->keyBy('match_profile_id');

        $isDirectOwner = (bool) ($ad->ownership_verified || $ad->vendorProfile?->is_direct_owner_verified);

        $matches = $profiles->filter(static function (TenantMatchProfile $profile) use ($ad, $isDirectOwner): bool {
            if ($profile->direct_owner_only && ! $isDirectOwner) {
                return false;
            }
            if ($profile->is_for_students && ! $ad->is_for_students) {
                return false;
            }
            if ($profile->is_for_expats && ! $ad->is_for_expats) {
                return false;
            }

            return true;
        })
            ->map(function (TenantMatchProfile $profile) use ($ad, $invitationsByProfile): array {
                $eval = $this->scoreAdAgainstProfile($ad, $profile);
                $fullName = trim((string) ($profile->user?->name ?? 'مستأجر'));
                $firstName = explode(' ', $fullName)[0] ?: 'مستأجر';
                $existingInvitation = $invitationsByProfile->get($profile->id);

                return [
                    'match_profile_id' => $profile->id,
                    'tenant_first_name' => $firstName,
                    'request_title' => $profile->title,
                    'match_score' => $eval['score'],
                    'matched_reasons' => $eval['matched_reasons'],
                    'budget_min' => $profile->budget_min !== null ? (float) $profile->budget_min : null,
                    'budget_max' => $profile->budget_max !== null ? (float) $profile->budget_max : null,
                    'move_in_date' => $profile->move_in_date?->format('Y-m-d'),
                    'rental_duration_months' => $profile->rental_duration_months,
                    'already_invited' => $existingInvitation !== null,
                    'invitation_status' => $existingInvitation?->status?->value,
                    'invitation_message' => $existingInvitation?->message,
                ];
            })
            ->filter(static fn (array $item): bool => $item['match_score'] >= $minScore)
            ->sortByDesc('match_score')
            ->take($limit)
            ->values()
            ->all();

        return [
            'ad_id' => $ad->id,
            'matching_tenants' => $matches,
        ];
    }

    public function inviteTenantForAd(int $adId, int $matchProfileId, int $landlordId, ?string $message = null): AdMatchInvitation
    {
        $ad = Ad::with(['area:id,name,city_id', 'vendorProfile:id,is_direct_owner_verified'])->findOrFail($adId);

        if ($ad->user_id !== $landlordId) {
            throw new \Exception('غير مصرح بإرسال دعوات لهذا الإعلان', 403);
        }

        $profile = TenantMatchProfile::active()->findOrFail($matchProfileId);

        if ($profile->user_id === $landlordId) {
            throw new \Exception('لا يمكنك إرسال دعوة معاينة لنفسك', 422);
        }

        $vendor = VendorProfile::with('activeSubscription.plan')
            ->where('user_id', $landlordId)
            ->first();

        $limit = $vendor?->activeSubscription?->plan
            ? (int) $vendor->activeSubscription->plan->matching_leads_limit
            : 3;

        $sentThisMonth = AdMatchInvitation::query()
            ->where('landlord_id', $landlordId)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        if ($limit !== -1 && $sentThisMonth >= $limit) {
            throw new \Exception('لقد استنفدت حد طلبات التطابق الشهرية في باقتك الحالية', 403);
        }

        $alreadyExists = AdMatchInvitation::query()
            ->where('ad_id', $adId)
            ->where('match_profile_id', $matchProfileId)
            ->exists();

        if ($alreadyExists) {
            throw new \Exception('تم إرسال دعوة لهذا الطلب بالفعل', 422);
        }

        $evaluation = $this->scoreAdAgainstProfile($ad, $profile);

        return DB::transaction(static function () use ($ad, $vendor, $landlordId, $profile, $evaluation, $message): AdMatchInvitation {
            $invitation = AdMatchInvitation::create([
                'ad_id' => $ad->id,
                'vendor_profile_id' => $vendor?->id ?? $ad->vendor_profile_id,
                'landlord_id' => $landlordId,
                'match_profile_id' => $profile->id,
                'tenant_id' => $profile->user_id,
                'match_score' => $evaluation['score'],
                'message' => $message,
                'status' => MatchInvitationStatus::Sent->value,
            ]);

            UserNotification::send([
                'user_id' => $profile->user_id,
                'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
                'title' => 'دعوة معاينة لوحدة مطابقة لطلبك',
                'body' => "أرسل لك المالك دعوة لمعاينة \"{$ad->title}\" بنسبة تطابق {$evaluation['score']}%",
                'related_id' => $invitation->id,
                'related_type' => AdMatchInvitation::class,
            ]);

            return $invitation->load(['ad:id,title,price,share_slug', 'matchProfile:id,title']);
        });
    }

    public function listInvitationsForTenant(int $tenantId, int $perPage = 15): LengthAwarePaginator
    {
        return AdMatchInvitation::query()
            ->where('tenant_id', $tenantId)
            ->select([
                'id',
                'ad_id',
                'vendor_profile_id',
                'landlord_id',
                'match_profile_id',
                'tenant_id',
                'match_score',
                'message',
                'status',
                'responded_at',
                'created_at',
            ])
            ->with([
                'ad:id,title,price,price_unit,share_slug,area_id',
                'ad.area:id,name,city_id',
                'ad.area.city:id,name',
                'matchProfile:id,title',
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function respondToInvitation(int $invitationId, string $decision, int $tenantId): AdMatchInvitation
    {
        $invitation = AdMatchInvitation::with('ad:id,title')->findOrFail($invitationId);

        if ($invitation->tenant_id !== $tenantId) {
            throw new \Exception('غير مصرح بالرد على هذه الدعوة', 403);
        }

        if (in_array($invitation->status, [MatchInvitationStatus::Accepted, MatchInvitationStatus::Declined], true)) {
            throw new \Exception('تم الرد على هذه الدعوة مسبقاً', 422);
        }

        $statusEnum = MatchInvitationStatus::from($decision);

        $invitation->update([
            'status' => $statusEnum->value,
            'responded_at' => now(),
        ]);

        $statusText = $statusEnum === MatchInvitationStatus::Accepted ? 'قبول' : 'رفض';

        UserNotification::send([
            'user_id' => $invitation->landlord_id,
            'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
            'title' => "تم {$statusText} دعوة المعاينة",
            'body' => "قام المستأجر بـ{$statusText} دعوتك لمعاينة \"{$invitation->ad?->title}\"",
            'related_id' => $invitation->id,
            'related_type' => AdMatchInvitation::class,
        ]);

        return $invitation->fresh(['ad:id,title,share_slug', 'matchProfile:id,title']);
    }

    /**
     * @param  array<int, string>  $matched
     * @param  array<int, string>  $unmatched
     */
    private function scoreBudget(
        float $price,
        ?string $adPriceUnit,
        TenantMatchProfile $profile,
        array &$matched,
        array &$unmatched
    ): int {
        $min = $profile->budget_min !== null ? (float) $profile->budget_min : null;
        $max = $profile->budget_max !== null ? (float) $profile->budget_max : null;

        if ($min === null && $max === null) {
            return 25;
        }

        $normalizedPrice = $this->normalizePriceToUnit($price, $adPriceUnit, $profile->price_unit ?? 'monthly');

        $aboveMin = $min === null || $normalizedPrice >= $min;
        $belowMax = $max === null || $normalizedPrice <= $max;

        if ($aboveMin && $belowMax) {
            $matched[] = 'مطابق للميزانية';

            return 25;
        }

        $bound = $normalizedPrice < ($min ?? 0) ? (float) $min : (float) $max;
        $diffRatio = $bound > 0 ? abs($normalizedPrice - $bound) / $bound : 1.0;

        if ($diffRatio <= 0.15) {
            $matched[] = 'قريب من ميزانيتك';

            return 15;
        }

        $unmatched[] = 'خارج نطاق الميزانية';

        if ($diffRatio <= 0.30) {
            return 6;
        }

        return 0;
    }

    private function normalizePriceToUnit(float $price, ?string $fromUnit, ?string $toUnit): float
    {
        $from = $fromUnit ?: 'monthly';
        $to = $toUnit ?: 'monthly';

        if ($from === $to) {
            return $price;
        }

        $monthly = match ($from) {
            'daily' => $price * 30.0,
            'weekly' => $price * 4.0,
            'yearly' => $price / 12.0,
            default => $price,
        };

        return match ($to) {
            'daily' => $monthly / 30.0,
            'weekly' => $monthly / 4.0,
            'yearly' => $monthly * 12.0,
            default => $monthly,
        };
    }

    /**
     * @param  array<int, string>  $matched
     * @param  array<int, string>  $unmatched
     */
    private function scoreLocation(Ad $ad, TenantMatchProfile $profile, array &$matched, array &$unmatched): int
    {
        $preferredAreas = array_map('intval', $profile->preferred_area_ids ?? []);
        $adAreaId = (int) $ad->area_id;
        $adCityId = (int) ($ad->area?->city_id ?? 0);

        if ($preferredAreas !== []) {
            if (in_array($adAreaId, $preferredAreas, true)) {
                $matched[] = 'في المنطقة المطلوبة';

                return 25;
            }

            if ($profile->city_id !== null && $adCityId === (int) $profile->city_id) {
                $matched[] = 'في نفس المحافظة';

                return 12;
            }

            $unmatched[] = 'موقع مختلف';

            return 0;
        }

        if ($profile->city_id !== null) {
            if ($adCityId === (int) $profile->city_id) {
                $matched[] = 'في نفس المحافظة';

                return 25;
            }

            $unmatched[] = 'موقع مختلف';

            return 0;
        }

        return 25;
    }

    /**
     * @param  array<int, string>  $matched
     */
    private function scoreBedroomsAndType(Ad $ad, TenantMatchProfile $profile, array &$matched): int
    {
        $points = 0;

        if ($profile->bedrooms_min === null && $profile->bedrooms_max === null) {
            $points += 8;
        } elseif ($ad->bedrooms_count !== null) {
            $b = (int) $ad->bedrooms_count;
            $bMin = $profile->bedrooms_min ?? 0;
            $bMax = $profile->bedrooms_max ?? 99;

            if ($b >= $bMin && $b <= $bMax) {
                $points += 8;
                $matched[] = 'عدد الغرف مطابق';
            } elseif (abs($b - ($b < $bMin ? $bMin : $bMax)) === 1) {
                $points += 4;
            }
        }

        $types = $profile->property_types ?? [];
        if ($types === []) {
            $points += 7;
        } elseif ($ad->property_type !== null && in_array($ad->property_type, $types, true)) {
            $points += 7;
            $matched[] = 'نوع العقار مطابق';
        }

        return $points;
    }

    /**
     * @param  array<int, string>  $matched
     * @param  array<int, string>  $unmatched
     */
    private function scoreMoveInDate(Ad $ad, TenantMatchProfile $profile, array &$matched, array &$unmatched): int
    {
        if ($profile->move_in_date === null || $ad->available_from === null) {
            if ($profile->move_in_date !== null) {
                $matched[] = 'متاح في تاريخ السكن المطلوب';
            }

            return 10;
        }

        if ($ad->available_from->lte($profile->move_in_date)) {
            $matched[] = 'متاح في تاريخ السكن المطلوب';

            return 10;
        }

        if ($ad->available_from->diffInDays($profile->move_in_date) <= 14) {
            return 5;
        }

        $unmatched[] = 'تاريخ التوفر بعد الموعد المطلوب';

        return 0;
    }

    /**
     * @param  array<int, string>  $matched
     */
    private function scoreFinishingAndFurnishing(Ad $ad, TenantMatchProfile $profile, array &$matched): int
    {
        $points = 0;

        if ($profile->is_furnished === null) {
            $points += 5;
        } elseif ((bool) $ad->is_furnished === (bool) $profile->is_furnished) {
            $points += 5;
            $matched[] = 'حالة الفرش مطابقة';
        }

        $finishingTypes = $profile->finishing_types ?? [];
        if ($finishingTypes === []) {
            $points += 5;
        } elseif ($ad->finishing_type !== null && in_array($ad->finishing_type, $finishingTypes, true)) {
            $points += 5;
            $matched[] = 'مستوى التشطيب مطابق';
        }

        return $points;
    }

    /**
     * @param  array<int, string>  $matched
     * @param  array<int, string>  $unmatched
     */
    private function scoreAmenitiesAndDuration(Ad $ad, TenantMatchProfile $profile, array &$matched, array &$unmatched): int
    {
        $points = 0;

        if (! $profile->pets_required) {
            $points += 5;
        } elseif ($ad->pets_allowed) {
            $points += 5;
            $matched[] = 'يسمح بالحيوانات الأليفة';
        } else {
            $unmatched[] = 'الحيوانات الأليفة غير مسموحة';
        }

        if (! $profile->parking_required) {
            $points += 5;
        } elseif ($ad->has_parking) {
            $points += 5;
            $matched[] = 'يوجد موقف سيارة';
        } else {
            $unmatched[] = 'لا يوجد موقف سيارة';
        }

        if ($profile->rental_duration_months === null || $ad->min_rental_months === null) {
            if ($profile->rental_duration_months !== null) {
                $matched[] = 'مدة الإيجار مناسبة';
            }
            $points += 5;
        } elseif ((int) $ad->min_rental_months <= (int) $profile->rental_duration_months) {
            $points += 5;
            $matched[] = 'مدة الإيجار مناسبة';
        }

        return $points;
    }

    /**
     * Match locations in two passes:
     * 1. Full normalized name (longest first, word-bounded) so "سيدي جابر" never hits "سيدى بشر".
     * 2. Only if pass 1 found nothing, allow a first-token match when that token is unique across all locations.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $locations
     * @return list<object>
     */
    private function matchLocationsFromPrompt(string $normalizedPrompt, \Illuminate\Support\Collection $locations): array
    {
        $prepared = [];
        $firstTokenCounts = [];

        foreach ($locations as $location) {
            $normLoc = $this->normalizeArabic((string) ($location->name ?? ''));
            if ($normLoc === '') {
                continue;
            }

            $stemLoc = (string) (preg_replace('/^ال/u', '', $normLoc) ?? $normLoc);
            $firstToken = explode(' ', $normLoc)[0] ?? '';

            if (mb_strlen($firstToken) >= 4) {
                $firstTokenCounts[$firstToken] = ($firstTokenCounts[$firstToken] ?? 0) + 1;
            }

            $prepared[] = [
                'model' => $location,
                'norm' => $normLoc,
                'stem' => $stemLoc,
                'first' => $firstToken,
                'length' => mb_strlen($normLoc),
            ];
        }

        usort($prepared, static fn (array $a, array $b): int => $b['length'] <=> $a['length']);

        // Pass 1: exact full name or Al-stripped full name with word boundaries
        $exactMatches = [];
        foreach ($prepared as $item) {
            if ($this->promptContainsWholePhrase($normalizedPrompt, $item['norm'])
                || ($item['stem'] !== '' && mb_strlen($item['stem']) >= 3 && $this->promptContainsWholePhrase($normalizedPrompt, $item['stem']))) {
                $exactMatches[] = $item['model'];
            }
        }

        if ($exactMatches !== []) {
            return $exactMatches;
        }

        // Pass 2: unambiguous unique first-token fallback only
        $uniquePrefixMatches = [];
        foreach ($prepared as $item) {
            $token = $item['first'];
            if (mb_strlen($token) >= 4
                && ($firstTokenCounts[$token] ?? 0) === 1
                && $this->promptContainsWholePhrase($normalizedPrompt, $token)) {
                $uniquePrefixMatches[] = $item['model'];
            }
        }

        return $uniquePrefixMatches;
    }

    private function promptContainsWholePhrase(string $normalizedPrompt, string $phrase): bool
    {
        if ($phrase === '') {
            return false;
        }

        $quoted = preg_quote($phrase, '/');

        return preg_match('/(?:^|[^\p{L}\p{N}])'.$quoted.'(?:$|[^\p{L}\p{N}])/u', $normalizedPrompt) === 1;
    }

    private function normalizeArabic(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[إأآا]/u', 'ا', $text) ?? $text;
        $text = preg_replace('/[ة]/u', 'ه', $text) ?? $text;
        $text = preg_replace('/[ى]/u', 'ي', $text) ?? $text;
        $text = preg_replace('/[ًٌٍَُِّْ]/u', '', $text) ?? $text;

        return trim($text);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeNonNullableDefaults(array $data): array
    {
        foreach ([
            'price_unit',
            'direct_owner_only',
            'is_for_students',
            'is_for_expats',
            'min_match_score',
            'notify_instant',
            'is_active',
        ] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === null) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
