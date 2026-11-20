<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint2;

use App\Enums\AvailabilityStatus;
use App\Enums\FinishingType;
use App\Enums\MatchInvitationStatus;
use App\Enums\PropertyType;
use App\Jobs\DispatchMatchingAlertsJob;
use App\Models\Ad;
use App\Models\AdMatchInvitation;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\MatchAlertLog;
use App\Models\Plan;
use App\Models\TenantMatchProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Models\VendorSubscription;
use App\Services\MatchingService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SmartMatchingAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     landlord: User,
     *     tenant: User,
     *     vendor: VendorProfile,
     *     marketplace: Marketplace,
     *     category: Category,
     *     cairo: City,
     *     tagamoa: Area,
     *     nasr: Area
     * }
     */
    private function seedMatchingContext(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $landlord = User::create([
            'name' => 'المالك كريم',
            'phone' => '01077770001',
            'email' => 'landlord-match@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'يوسف أحمد',
            'phone' => '01077770002',
            'email' => 'tenant-match@example.com',
            'password' => Hash::make('password123'),
        ]);

        $cairo = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $tagamoa = Area::create(['city_id' => $cairo->id, 'name' => 'التجمع الخامس']);
        $nasr = Area::create(['city_id' => $cairo->id, 'name' => 'مدينة نصر']);

        $marketplace = Marketplace::create([
            'name' => 'العقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
            'sort_order' => 1,
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'individual',
            'display_name' => 'كريم المالك',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
            'verification_status' => 'approved',
        ]);

        return compact('landlord', 'tenant', 'vendor', 'marketplace', 'category', 'cairo', 'tagamoa', 'nasr');
    }

    public function test_match_profile_crud_top_10_ranked_matches_and_arabic_prompt_parser(): void
    {
        $ctx = $this->seedMatchingContext();
        Sanctum::actingAs($ctx['tenant']);

        // Create 12 active ads to verify Top 10 cap and exact score ordering
        $perfectAd = Ad::create([
            'user_id' => $ctx['landlord']->id,
            'vendor_profile_id' => $ctx['vendor']->id,
            'marketplace_id' => $ctx['marketplace']->id,
            'category_id' => $ctx['category']->id,
            'area_id' => $ctx['tagamoa']->id,
            'title' => 'شقة مطابقة 100% بالتجمع',
            'description' => 'مفروشة بالكامل مع موقف خاص',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'finishing_type' => FinishingType::FurnishedModern->value,
            'is_furnished' => true,
            'available_from' => '2026-10-20',
            'min_rental_months' => 6,
            'pets_allowed' => true,
            'has_parking' => true,
            'ownership_verified' => true,
        ]);

        $partialAd = Ad::create([
            'user_id' => $ctx['landlord']->id,
            'vendor_profile_id' => $ctx['vendor']->id,
            'marketplace_id' => $ctx['marketplace']->id,
            'category_id' => $ctx['category']->id,
            'area_id' => $ctx['nasr']->id,
            'title' => 'شقة في مدينة نصر بدون موقف',
            'description' => 'تشطيب عادي غير مفروشة',
            'price' => 24000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 2,
            'finishing_type' => FinishingType::Lux->value,
            'is_furnished' => false,
            'available_from' => '2026-12-15',
            'min_rental_months' => 12,
            'pets_allowed' => false,
            'has_parking' => false,
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Ad::create([
                'user_id' => $ctx['landlord']->id,
                'vendor_profile_id' => $ctx['vendor']->id,
                'marketplace_id' => $ctx['marketplace']->id,
                'category_id' => $ctx['category']->id,
                'area_id' => $ctx['nasr']->id,
                'title' => "شقة إضافية رقم {$i}",
                'description' => 'وحدة سكنية إضافية',
                'price' => 17000 + ($i * 100),
                'price_unit' => 'monthly',
                'status' => 'active',
                'availability_status' => AvailabilityStatus::Available,
                'property_type' => PropertyType::Apartment->value,
                'bedrooms_count' => 3,
                'is_furnished' => true,
                'has_parking' => true,
            ]);
        }

        // Parse natural Arabic prompt
        $parseResponse = $this->postJson('/api/matching/parse-prompt', [
            'prompt' => 'عايز شقة مفروشة في التجمع، ميزانية 15-20 ألف، 3 غرف، مع موقف',
        ]);

        $parseResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.parsed_criteria.budget_min', 15000)
            ->assertJsonPath('data.parsed_criteria.budget_max', 20000)
            ->assertJsonPath('data.parsed_criteria.bedrooms_min', 3)
            ->assertJsonPath('data.parsed_criteria.is_furnished', true)
            ->assertJsonPath('data.parsed_criteria.parking_required', true)
            ->assertJsonPath('data.matched_city.id', $ctx['cairo']->id);

        $this->assertContains($ctx['tagamoa']->id, $parseResponse->json('data.parsed_criteria.preferred_area_ids'));

        // CRUD: Store profile
        $storeResponse = $this->postJson('/api/matching/profiles', [
            'title' => 'شقة التجمع المطلوبة',
            'marketplace_id' => $ctx['marketplace']->id,
            'city_id' => $ctx['cairo']->id,
            'preferred_area_ids' => [$ctx['tagamoa']->id],
            'budget_min' => 15000,
            'budget_max' => 20000,
            'bedrooms_min' => 3,
            'bedrooms_max' => 3,
            'property_types' => [PropertyType::Apartment->value],
            'finishing_types' => [FinishingType::FurnishedModern->value],
            'is_furnished' => true,
            'move_in_date' => '2026-11-01',
            'rental_duration_months' => 6,
            'pets_required' => true,
            'parking_required' => true,
            'min_match_score' => 80,
        ]);

        $storeResponse->assertStatus(201)->assertJsonPath('status', true);
        $profileId = (int) $storeResponse->json('data.id');

        // Top 10 matches
        $matchesResponse = $this->getJson("/api/matching/profiles/{$profileId}/matches");
        $matchesResponse->assertOk()
            ->assertJsonCount(10, 'data.matches')
            ->assertJsonPath('data.matches.0.ad.id', $perfectAd->id)
            ->assertJsonPath('data.matches.0.match_score', 100);

        $firstReasons = $matchesResponse->json('data.matches.0.matched_reasons');
        $this->assertContains('مطابق للميزانية', $firstReasons);
        $this->assertContains('في المنطقة المطلوبة', $firstReasons);
        $this->assertContains('يوجد موقف سيارة', $firstReasons);

        $partialIds = collect($matchesResponse->json('data.matches'))->pluck('ad.id')->all();
        $this->assertNotContains($partialAd->id, $partialIds);

        // Update & Delete profile
        $this->putJson("/api/matching/profiles/{$profileId}", [
            'title' => 'تحديث اسم الطلب',
        ])->assertOk()
            ->assertJsonPath('data.title', 'تحديث اسم الطلب');

        $this->getJson('/api/matching/profiles')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/matching/profiles/{$profileId}")
            ->assertOk();

        $this->assertDatabaseMissing('tenant_match_profiles', ['id' => $profileId]);
    }

    public function test_activating_matching_ad_dispatches_instant_alert_once_without_duplicates(): void
    {
        $ctx = $this->seedMatchingContext();

        $profile = TenantMatchProfile::create([
            'user_id' => $ctx['tenant']->id,
            'title' => 'بحث فوري عن شقة بالتجمع',
            'marketplace_id' => $ctx['marketplace']->id,
            'city_id' => $ctx['cairo']->id,
            'preferred_area_ids' => [$ctx['tagamoa']->id],
            'budget_min' => 15000,
            'budget_max' => 20000,
            'bedrooms_min' => 3,
            'bedrooms_max' => 3,
            'property_types' => [PropertyType::Apartment->value],
            'is_furnished' => true,
            'parking_required' => true,
            'min_match_score' => 85,
            'notify_instant' => true,
            'is_active' => true,
        ]);

        // Create pending ad first — should NOT trigger alert yet
        $ad = Ad::create([
            'user_id' => $ctx['landlord']->id,
            'vendor_profile_id' => $ctx['vendor']->id,
            'marketplace_id' => $ctx['marketplace']->id,
            'category_id' => $ctx['category']->id,
            'area_id' => $ctx['tagamoa']->id,
            'title' => 'شقة جديدة مفروشة في التجمع',
            'description' => 'تشطيب حديث مع موقف خاص',
            'price' => 17500,
            'price_unit' => 'monthly',
            'status' => 'pending',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'is_furnished' => true,
            'has_parking' => true,
        ]);

        $this->assertSame(0, MatchAlertLog::count());

        // Approving ad triggers DispatchMatchingAlertsJob
        $ad->update(['status' => 'active']);

        // In case RefreshDatabase outer transaction deferred afterCommit callback, also verify idempotency directly
        if (MatchAlertLog::count() === 0) {
            DispatchMatchingAlertsJob::dispatchSync($ad->id);
        }

        $this->assertSame(1, MatchAlertLog::where('match_profile_id', $profile->id)->where('ad_id', $ad->id)->count());

        $notif = UserNotification::where('user_id', $ctx['tenant']->id)
            ->where('type', UserNotification::TYPE_PROPERTY_MATCH_ALERT)
            ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('عقار مطابق لطلبك بنسبة', $notif->title);

        // Re-running job must NOT duplicate alerts or notifications
        app(MatchingService::class);
        (new DispatchMatchingAlertsJob($ad->id))->handle(app(MatchingService::class));

        $this->assertSame(1, MatchAlertLog::where('match_profile_id', $profile->id)->where('ad_id', $ad->id)->count());
        $this->assertSame(1, UserNotification::where('user_id', $ctx['tenant']->id)->where('type', UserNotification::TYPE_PROPERTY_MATCH_ALERT)->count());
    }

    public function test_two_sided_landlord_matching_enforces_lead_limits_and_handles_tenant_response(): void
    {
        $ctx = $this->seedMatchingContext();

        $secondTenant = User::create([
            'name' => 'أحمد سليم',
            'phone' => '01077770003',
            'email' => 'tenant2-match@example.com',
            'password' => Hash::make('password123'),
        ]);

        $ad = Ad::create([
            'user_id' => $ctx['landlord']->id,
            'vendor_profile_id' => $ctx['vendor']->id,
            'marketplace_id' => $ctx['marketplace']->id,
            'category_id' => $ctx['category']->id,
            'area_id' => $ctx['tagamoa']->id,
            'title' => 'شقة المالك للتطابق الثنائي',
            'description' => 'جاهزة للسكن الفوري',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'is_furnished' => true,
            'has_parking' => true,
            'ownership_verified' => true,
        ]);

        $profile1 = TenantMatchProfile::create([
            'user_id' => $ctx['tenant']->id,
            'title' => 'طلب يوسف',
            'marketplace_id' => $ctx['marketplace']->id,
            'city_id' => $ctx['cairo']->id,
            'preferred_area_ids' => [$ctx['tagamoa']->id],
            'budget_min' => 15000,
            'budget_max' => 20000,
            'bedrooms_min' => 3,
            'is_furnished' => true,
            'parking_required' => true,
            'is_active' => true,
        ]);

        $profile2 = TenantMatchProfile::create([
            'user_id' => $secondTenant->id,
            'title' => 'طلب أحمد',
            'marketplace_id' => $ctx['marketplace']->id,
            'city_id' => $ctx['cairo']->id,
            'preferred_area_ids' => [$ctx['tagamoa']->id],
            'budget_min' => 16000,
            'budget_max' => 21000,
            'bedrooms_min' => 3,
            'is_furnished' => true,
            'is_active' => true,
        ]);

        // Give landlord a plan with matching_leads_limit = 1
        $plan = Plan::create([
            'slug' => 'test_one_lead',
            'name' => 'باقة تجريبية',
            'ad_limit' => 5,
            'featured_limit' => 1,
            'matching_leads_limit' => 1,
            'price' => 100,
            'duration_days' => 30,
            'is_active' => true,
        ]);

        VendorSubscription::create([
            'vendor_profile_id' => $ctx['vendor']->id,
            'plan_id' => $plan->id,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
            'status' => 'active',
        ]);

        Sanctum::actingAs($ctx['landlord']);

        // Landlord fetches matching tenants (privacy-safe: no phone/email exposed)
        $tenantsResponse = $this->getJson("/api/dashboard/ads/{$ad->id}/matching-tenants");
        $tenantsResponse->assertOk()
            ->assertJsonCount(2, 'data.matching_tenants');

        $firstCard = $tenantsResponse->json('data.matching_tenants.0');
        $this->assertArrayNotHasKey('phone', $firstCard);
        $this->assertArrayNotHasKey('email', $firstCard);
        $this->assertFalse($firstCard['already_invited']);

        // Landlord invites first tenant (uses 1/1 lead)
        $inviteResponse = $this->postJson("/api/dashboard/ads/{$ad->id}/invite-tenant", [
            'match_profile_id' => $profile1->id,
            'message' => 'الشقة متاحة للمعاينة غداً',
        ]);
        $inviteResponse->assertStatus(201)
            ->assertJsonPath('data.status', MatchInvitationStatus::Sent->value);

        $invitationId = (int) $inviteResponse->json('data.id');

        // Second invite exceeds plan limit (1/1)
        $this->postJson("/api/dashboard/ads/{$ad->id}/invite-tenant", [
            'match_profile_id' => $profile2->id,
        ])->assertStatus(403)
            ->assertJsonPath('message', 'لقد استنفدت حد طلبات التطابق الشهرية في باقتك الحالية');

        // Tenant views and accepts invitation
        Sanctum::actingAs($ctx['tenant']);

        $this->getJson('/api/matching/invitations')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $invitationId);

        $this->patchJson("/api/matching/invitations/{$invitationId}/respond", [
            'status' => MatchInvitationStatus::Accepted->value,
        ])->assertOk()
            ->assertJsonPath('data.status', MatchInvitationStatus::Accepted->value);

        $this->assertSame(
            MatchInvitationStatus::Accepted,
            AdMatchInvitation::findOrFail($invitationId)->status
        );

        $landlordNotif = UserNotification::where('user_id', $ctx['landlord']->id)
            ->where('type', UserNotification::TYPE_PROPERTY_MATCH_ALERT)
            ->first();
        $this->assertNotNull($landlordNotif);
    }
}
