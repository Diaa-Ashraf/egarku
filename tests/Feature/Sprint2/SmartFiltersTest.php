<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint2;

use App\Enums\AvailabilityStatus;
use App\Enums\FinishingType;
use App\Enums\PropertyType;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartFiltersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     marketplace: Marketplace,
     *     cairo: City,
     *     tagamoa: Area,
     *     maadi: Area,
     *     nasr: Area,
     *     perfectAd: Ad,
     *     unfurnishedAd: Ad,
     *     rentedAd: Ad
     * }
     */
    private function seedListingCatalog(): array
    {
        $owner = User::create([
            'name' => 'المالك طارق',
            'phone' => '01011112222',
            'email' => 'tariq@example.com',
            'password' => Hash::make('password123'),
        ]);

        $broker = User::create([
            'name' => 'شركة الوساطة',
            'phone' => '01011113333',
            'email' => 'broker@example.com',
            'password' => Hash::make('password123'),
        ]);

        $cairo = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $tagamoa = Area::create(['city_id' => $cairo->id, 'name' => 'التجمع الخامس']);
        $maadi = Area::create(['city_id' => $cairo->id, 'name' => 'المعادي']);
        $nasr = Area::create(['city_id' => $cairo->id, 'name' => 'مدينة نصر']);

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

        $ownerProfile = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'individual',
            'display_name' => 'طارق المالك',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
            'verification_status' => 'approved',
        ]);

        $brokerProfile = VendorProfile::create([
            'user_id' => $broker->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'company',
            'display_name' => 'وسيط التجمع',
            'is_verified' => true,
            'is_direct_owner_verified' => false,
            'verification_status' => 'approved',
        ]);

        $perfectAd = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $ownerProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $tagamoa->id,
            'title' => 'شقة مفروشة فاخرة بالتجمع الخامس',
            'description' => 'قريبة من الجامعة الأمريكية مع جراج خاص',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'bathrooms_count' => 2,
            'finishing_type' => FinishingType::FurnishedModern->value,
            'is_furnished' => true,
            'available_from' => '2026-10-15',
            'min_rental_months' => 6,
            'pets_allowed' => true,
            'has_parking' => true,
            'ownership_verified' => true,
        ]);

        $unfurnishedAd = Ad::create([
            'user_id' => $broker->id,
            'vendor_profile_id' => $brokerProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $maadi->id,
            'title' => 'شقة سوبر لوكس غير مفروشة بالمعادي',
            'description' => 'مساحة واسعة في المعادي دجلة',
            'price' => 14000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 2,
            'bathrooms_count' => 1,
            'finishing_type' => FinishingType::SuperLux->value,
            'is_furnished' => false,
            'available_from' => '2026-12-20',
            'min_rental_months' => 12,
            'pets_allowed' => false,
            'has_parking' => false,
            'ownership_verified' => false,
        ]);

        $rentedAd = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $ownerProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $nasr->id,
            'title' => 'شقة مؤجرة بمدينة نصر',
            'description' => 'تم تأجيرها ولا يجب أن تظهر بالبحث',
            'price' => 15000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Rented,
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'is_furnished' => true,
            'has_parking' => true,
        ]);

        return compact('marketplace', 'cairo', 'tagamoa', 'maadi', 'nasr', 'perfectAd', 'unfurnishedAd', 'rentedAd');
    }

    public function test_marketplace_ads_endpoint_supports_smart_filters_and_excludes_rented_units(): void
    {
        $catalog = $this->seedListingCatalog();
        $slug = $catalog['marketplace']->slug;

        // Default browse excludes rented unit
        $all = $this->getJson("/api/marketplace/{$slug}/ads");
        $all->assertOk()->assertJsonPath('meta.total', 2);
        $ids = collect($all->json('data'))->pluck('id')->all();
        $this->assertNotContains($catalog['rentedAd']->id, $ids);

        // Multi-area + budget + rooms + furnished=1 + parking + pets + move_in_date + duration + direct_owner_only
        $query = http_build_query([
            'area_ids' => [$catalog['tagamoa']->id, $catalog['maadi']->id],
            'price_min' => 15000,
            'price_max' => 20000,
            'bedrooms_min' => 3,
            'property_type' => PropertyType::Apartment->value,
            'finishing_type' => FinishingType::FurnishedModern->value,
            'is_furnished' => 1,
            'move_in_date' => '2026-11-01',
            'rental_duration_months' => 6,
            'pets_allowed' => 1,
            'has_parking' => 1,
            'direct_owner_only' => 1,
        ]);

        $filtered = $this->getJson("/api/marketplace/{$slug}/ads?{$query}");
        $filtered->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $catalog['perfectAd']->id)
            ->assertJsonPath('data.0.is_furnished', true)
            ->assertJsonPath('data.0.has_parking', true)
            ->assertJsonPath('data.0.pets_allowed', true)
            ->assertJsonPath('data.0.ownership_verified', true)
            ->assertJsonPath('data.0.is_direct_owner_verified', true);

        // Explicitly filtering is_furnished=0 returns only unfurnished units
        $unfurnished = $this->getJson("/api/marketplace/{$slug}/ads?is_furnished=0");
        $unfurnished->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $catalog['unfurnishedAd']->id)
            ->assertJsonPath('data.0.is_furnished', false);
    }

    public function test_search_endpoint_supports_both_smart_filters_and_legacy_keyword_queries(): void
    {
        $catalog = $this->seedListingCatalog();

        // Filter-only search without q parameter
        $filterOnly = $this->getJson('/api/search?'.http_build_query([
            'city_id' => $catalog['cairo']->id,
            'finishing_type' => FinishingType::SuperLux->value,
            'is_furnished' => 0,
            'price_max' => 16000,
        ]));

        $filterOnly->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.ads.0.id', $catalog['unfurnishedAd']->id);

        // Legacy keyword query remains backward compatible and excludes rented unit
        $legacy = $this->getJson('/api/search?q='.urlencode('شقة القاهرة'));
        $legacy->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.meta.total', 2);

        $legacyIds = collect($legacy->json('data.ads'))->pluck('id')->all();
        $this->assertNotContains($catalog['rentedAd']->id, $legacyIds);
    }
}
