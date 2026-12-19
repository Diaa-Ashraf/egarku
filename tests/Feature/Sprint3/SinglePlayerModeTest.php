<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint3;

use App\Enums\AvailabilityStatus;
use App\Models\Ad;
use App\Models\AdDailyStat;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\User;
use App\Models\VendorProfile;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SinglePlayerModeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, otherUser: User, primaryAd: Ad, secondaryAd: Ad}
     */
    private function seedOwnerAds(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $owner = User::create([
            'name' => 'المالك حسن',
            'phone' => '01099990001',
            'email' => 'hassan-owner@example.com',
            'password' => Hash::make('password123'),
        ]);

        $otherUser = User::create([
            'name' => 'مستخدم آخر',
            'phone' => '01099990002',
            'email' => 'other-user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'مصر الجديدة']);
        $marketplace = Marketplace::create([
            'name' => 'العقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق للإيجار',
            'slug' => 'apartments',
            'sort_order' => 1,
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'individual',
            'display_name' => 'حسن المالك المباشر',
            'whatsapp' => '01099990001',
            'work_phone' => '01099990001',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
            'verification_status' => 'approved',
        ]);

        $primaryAd = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بمصر الجديدة شارع الثورة',
            'description' => 'تشطيب ممتاز وموقع هادئ',
            'price' => 17000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'bedrooms_count' => 3,
            'bathrooms_count' => 2,
            'area_sqm' => 160,
            'ownership_verified' => true,
        ]);

        $secondaryAd = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'وحدة أخرى متاحة لنفس المالك',
            'description' => 'وحدة قريبة بنفس المنطقة',
            'price' => 13500,
            'price_unit' => 'monthly',
            'status' => 'active',
            'bedrooms_count' => 2,
        ]);

        return compact('owner', 'otherUser', 'primaryAd', 'secondaryAd');
    }

    public function test_public_share_routes_and_contact_attribution_record_daily_stats(): void
    {
        $ctx = $this->seedOwnerAds();
        $slug = $ctx['primaryAd']->share_slug;

        // API public share endpoint with WhatsApp source
        $apiResponse = $this->getJson("/api/u/{$slug}?src=whatsapp");
        $apiResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.ad.id', $ctx['primaryAd']->id)
            ->assertJsonPath('data.availability.is_available', true)
            ->assertJsonPath('data.owner_contact.is_direct_owner_verified', true);

        // Web OpenGraph HTML endpoint with Facebook source
        $webResponse = $this->get("/u/{$slug}?src=facebook");
        $webResponse->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:url"', false)
            ->assertSee($ctx['primaryAd']->title)
            ->assertSee('متاحة');

        // Contact attribution recording
        Sanctum::actingAs($ctx['otherUser']);
        $this->postJson("/api/ads/{$ctx['primaryAd']->id}/contact", [
            'type' => 'whatsapp',
            'source' => 'whatsapp',
        ])->assertOk();

        $this->postJson("/api/ads/{$ctx['primaryAd']->id}/contact", [
            'type' => 'inquiry',
            'message' => 'هل الشقة متاحة للمعاينة غداً؟',
            'source' => 'facebook',
        ])->assertOk();

        $waStat = AdDailyStat::where('ad_id', $ctx['primaryAd']->id)
            ->where('source', 'whatsapp')
            ->firstOrFail();
        $fbStat = AdDailyStat::where('ad_id', $ctx['primaryAd']->id)
            ->where('source', 'facebook')
            ->firstOrFail();

        $this->assertSame(1, $waStat->views_count);
        $this->assertSame(1, $waStat->whatsapp_clicks);
        $this->assertSame(1, $fbStat->views_count);
        $this->assertSame(1, $fbStat->inquiries_count);
    }

    public function test_availability_toggle_hides_from_search_keeps_share_link_alive_and_returns_share_kit(): void
    {
        $ctx = $this->seedOwnerAds();
        $ad = $ctx['primaryAd'];

        // Non-owner cannot toggle availability
        Sanctum::actingAs($ctx['otherUser']);
        $this->patchJson("/api/dashboard/ads/{$ad->id}/availability", [
            'availability_status' => AvailabilityStatus::Reserved->value,
        ])->assertStatus(403);

        // Owner toggles available -> reserved -> rented
        Sanctum::actingAs($ctx['owner']);
        $this->patchJson("/api/dashboard/ads/{$ad->id}/availability", [
            'availability_status' => AvailabilityStatus::Reserved->value,
        ])->assertOk()
            ->assertJsonPath('data.availability_status', AvailabilityStatus::Reserved->value);

        $this->patchJson("/api/dashboard/ads/{$ad->id}/availability", [
            'availability_status' => AvailabilityStatus::Rented->value,
        ])->assertOk()
            ->assertJsonPath('data.availability_status', AvailabilityStatus::Rented->value);

        // Rented ad disappears from public search
        $searchIds = collect($this->getJson('/api/search?q='.urlencode('مصر الجديدة'))->json('data.ads'))
            ->pluck('id')
            ->all();
        $this->assertNotContains($ad->id, $searchIds);
        $this->assertContains($ctx['secondaryAd']->id, $searchIds);

        // Public share link remains alive with is_available=false and other_owner_ads populated
        $publicShare = $this->getJson("/api/u/{$ad->share_slug}?src=wa");
        $publicShare->assertOk()
            ->assertJsonPath('data.availability.status', AvailabilityStatus::Rented->value)
            ->assertJsonPath('data.availability.is_available', false)
            ->assertJsonPath('data.other_owner_ads.0.id', $ctx['secondaryAd']->id);

        // Share kit returns UTM links, Arabic copy & source breakdown
        $kit = $this->getJson("/api/dashboard/ads/{$ad->id}/share-kit");
        $kit->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.ad.availability_status', AvailabilityStatus::Rented->value)
            ->assertJsonPath('data.analytics.totals.views_count', 1);

        $this->assertStringContainsString('?src=wa', $kit->json('data.links.whatsapp_url'));
        $this->assertStringContainsString('?src=fb', $kit->json('data.links.facebook_url'));
        $this->assertStringContainsString($ad->title, $kit->json('data.copy.whatsapp_copy'));
        $this->assertSame('whatsapp', $kit->json('data.analytics.by_source.0.source'));
    }

    public function test_share_kit_channel_attribution_and_dashboard_views_stay_live_after_cache_warmup(): void
    {
        $ctx = $this->seedOwnerAds();
        $ad = $ctx['primaryAd'];
        $slug = $ad->share_slug;

        // Warm both dashboard stats cache and share-kit cache at 0 views
        Sanctum::actingAs($ctx['owner']);
        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.ads.total_views', 0);

        $this->getJson("/api/dashboard/ads/{$ad->id}/share-kit")
            ->assertOk()
            ->assertJsonPath('data.analytics.totals.views_count', 0)
            ->assertJsonCount(0, 'data.analytics.by_source');

        // Clear Sanctum guard so the following visits/clicks execute as a real unauthenticated guest
        app('auth')->forgetGuards();

        // Guest opens ?src=wa and ?src=fb share links (must not be publicly cached)
        $apiWa = $this->getJson("/api/u/{$slug}?src=wa");
        $apiWa->assertOk();
        $this->assertStringContainsString('no-store', (string) $apiWa->headers->get('Cache-Control'));

        $webFb = $this->get("/u/{$slug}?src=fb");
        $webFb->assertOk()
            ->assertSee('?src=facebook', false)
            ->assertSee("trackShareContact('whatsapp')", false);
        $this->assertStringContainsString('no-store', (string) $webFb->headers->get('Cache-Control'));

        // Guest WhatsApp click with source=wa and direct ad view with ?src=wa
        $this->postJson("/api/ads/{$ad->id}/contact", [
            'type' => 'whatsapp',
            'source' => 'wa',
        ])->assertOk();

        // Guest phone reveal with >30-char UTM source and array query param must succeed without 422/500
        $this->postJson("/api/ads/{$ad->id}/contact", [
            'type' => 'phone',
            'source' => 'facebook_paid_carousel_2026_alexandria_campaign',
        ])->assertOk();

        $this->postJson("/api/ads/{$ad->id}/contact?src[]=wa", [
            'type' => 'whatsapp',
        ])->assertOk();

        // Verify guest contact persistence and normalized usage_events source
        $this->assertDatabaseHas('contact_logs', [
            'ad_id' => $ad->id,
            'user_id' => null,
            'contact_type' => 'whatsapp',
        ]);
        $this->assertDatabaseHas('usage_events', [
            'ad_id' => $ad->id,
            'event_type' => 'whatsapp_click',
        ]);
        $waEventMeta = \App\Models\UsageEvent::query()
            ->where('ad_id', $ad->id)
            ->where('event_type', 'whatsapp_click')
            ->first()?->meta;
        $this->assertSame('whatsapp', $waEventMeta['source'] ?? null);

        $adDetail = $this->getJson("/api/ads/{$ad->id}?src=wa")->assertOk();
        $this->assertSame(3, (int) $adDetail->json('data.ad.views_count'));

        // Share kit must immediately reflect both whatsapp (2 views, 1 wa click) and facebook (1 view)
        Sanctum::actingAs($ctx['owner']);
        $kit = $this->getJson("/api/dashboard/ads/{$ad->id}/share-kit")->assertOk();
        $bySource = collect($kit->json('data.analytics.by_source'))->keyBy('source');

        $this->assertSame(2, (int) ($bySource->get('whatsapp')['views_count'] ?? 0));
        $this->assertSame(1, (int) ($bySource->get('whatsapp')['whatsapp_clicks'] ?? 0));
        $this->assertSame(1, (int) ($bySource->get('facebook')['views_count'] ?? 0));

        // Dashboard Overview total_views and most_viewed_ad must match live ad views_count (3)
        $stats = $this->getJson('/api/dashboard/stats')->assertOk();
        $this->assertSame(3, (int) $stats->json('data.ads.total_views'));
        $this->assertSame(3, (int) $stats->json('data.most_viewed_ad.views_count'));
        $this->assertSame(3, (int) $stats->json('data.ads.total_contacts'));

        // Global CacheVersion::bump('dashboard') must invalidate per-owner stats/analytics even on tag-supporting drivers
        $this->getJson('/api/dashboard/analytics')->assertOk();
        \Illuminate\Support\Facades\DB::table('ads')->where('id', $ad->id)->update(['views_count' => 9]);
        \App\Support\CacheVersion::bump('dashboard');
        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.ads.total_views', 9);
        $this->assertSame(9, (int) collect($this->getJson('/api/dashboard/analytics')->assertOk()->json('data.ads_performance'))
            ->firstWhere('id', $ad->id)['views_count']);

        $myAds = $this->getJson('/api/dashboard/ads')->assertOk();
        $primaryFromList = collect($myAds->json('data'))->firstWhere('id', $ad->id);
        $this->assertSame(9, (int) ($primaryFromList['views_count'] ?? -1));
    }
}
