<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SavedAdsTest extends TestCase
{
    use RefreshDatabase;

    private function createTestAd(): array
    {
        $user = User::factory()->create();
        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);
        $marketplace = Marketplace::create(['name' => 'سوق العقارات', 'slug' => 'real-estate', 'is_active' => true]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق سكنية',
            'slug' => 'apartments',
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'Test Owner',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
        ]);

        $ad = Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مفروشة للإيجار في المعادي',
            'description' => 'شقة مميزة قريبة من الخدمات',
            'price' => 14000,
            'price_unit' => 'monthly',
            'bedrooms_count' => 3,
            'bathrooms_count' => 2,
            'area_sqm' => 155,
            'status' => 'active',
            'availability_status' => 'available',
        ]);

        return [$user, $ad];
    }

    public function test_guest_cannot_access_saved_ads_endpoints(): void
    {
        $this->getJson('/api/ads/saved-ids')->assertUnauthorized();
        $this->getJson('/api/ads/saved-ads')->assertUnauthorized();
        $this->postJson('/api/ads/1/save')->assertUnauthorized();
    }

    public function test_user_can_toggle_save_and_fetch_saved_ids_and_cards(): void
    {
        Cache::flush();
        [, $ad] = $this->createTestAd();
        $client = User::factory()->create();

        Sanctum::actingAs($client);

        $this->postJson("/api/ads/{$ad->id}/save")
            ->assertOk()
            ->assertJsonPath('data.saved', true);

        $this->getJson('/api/ads/saved-ids')
            ->assertOk()
            ->assertJsonPath('data.ids', [$ad->id]);

        $savedResponse = $this->getJson('/api/ads/saved-ads')
            ->assertOk()
            ->assertJsonPath('data.0.id', $ad->id)
            ->assertJsonPath('data.0.bedrooms_count', 3)
            ->assertJsonPath('data.0.bathrooms_count', 2)
            ->assertJsonPath('data.0.area_sqm', 155)
            ->assertJsonPath('data.0.vendor_name', 'Test Owner')
            ->assertJsonPath('data.0.category_name', 'شقق سكنية')
            ->assertJsonPath('data.0.is_saved', true);

        $this->assertNotEmpty($savedResponse->json('meta'));

        $this->postJson("/api/ads/{$ad->id}/save")
            ->assertOk()
            ->assertJsonPath('data.saved', false);

        $this->getJson('/api/ads/saved-ids')
            ->assertOk()
            ->assertJsonPath('data.ids', []);

        $this->getJson('/api/ads/saved-ads')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_toggling_nonexistent_ad_returns_not_found(): void
    {
        $client = User::factory()->create();
        Sanctum::actingAs($client);

        $this->postJson('/api/ads/999999/save')->assertNotFound();
    }
}
