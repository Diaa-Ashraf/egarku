<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\TenantMatchProfile;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\MatchingService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteQaFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_natural_arabic_sentence_search_filters_by_area_furnished_flag_and_budget(): void
    {
        $owner = User::create([
            'name' => 'مالك سكندري',
            'email' => 'alex-owner@example.com',
            'phone' => '01012340001',
            'password' => Hash::make('password123'),
        ]);

        $alexandria = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $cairo = City::create(['name' => 'القاهرة', 'country' => 'EG']);

        $smouha = Area::create(['city_id' => $alexandria->id, 'name' => 'سموحة']);
        $newCairo = Area::create(['city_id' => $cairo->id, 'name' => 'التجمع الخامس']);
        $sheraton = Area::create(['city_id' => $cairo->id, 'name' => 'شيراتون']);

        $marketplace = Marketplace::create([
            'name' => 'عقارات سكنية وتجارية',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $apartmentsCategory = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب الإسكندرية المعتمد',
            'vendor_type' => 'company',
            'verification_status' => 'approved',
            'is_verified' => true,
            'work_phone' => '01099001122',
            'whatsapp' => '01099001122',
        ]);

        $matchingSmouhaApartment = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $apartmentsCategory->id,
            'area_id' => $smouha->id,
            'title' => 'شقة مفروشة حديثة قريبة من نادي سموحة',
            'description' => 'شقة ثلاث غرف جاهزة للسكن الفوري',
            'price' => 15000,
            'price_unit' => 'monthly',
            'is_furnished' => true,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Unfurnished apartment in Smouha (should be excluded by مفروشة)
        Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $apartmentsCategory->id,
            'area_id' => $smouha->id,
            'title' => 'شقة غير مفروشة في سموحة',
            'description' => 'شقة فاضية على المفتاح',
            'price' => 12000,
            'price_unit' => 'monthly',
            'is_furnished' => false,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Over-budget furnished villa in New Cairo (excluded by both area and budget)
        Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $apartmentsCategory->id,
            'area_id' => $newCairo->id,
            'title' => 'فيلا مفروشة في التجمع الخامس',
            'description' => 'فيلا كبيرة مع حديقة خاصة',
            'price' => 85000,
            'price_unit' => 'monthly',
            'is_furnished' => true,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Administrative office in Sheraton over budget
        Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $apartmentsCategory->id,
            'area_id' => $sheraton->id,
            'title' => 'مكتب إداري في شيراتون',
            'description' => 'مقر شركة جاهز',
            'price' => 38000,
            'price_unit' => 'monthly',
            'is_furnished' => true,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $response = $this->getJson('/api/search?q='.urlencode('عايز شقة مفروشة في سموحة تحت 20000'));

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.ads.0.id', $matchingSmouhaApartment->id);
    }

    public function test_guest_can_reveal_advertiser_phone_and_whatsapp_without_logging_in(): void
    {
        $owner = User::create([
            'name' => 'مالك مباشر',
            'email' => 'guest-contact-owner@example.com',
            'phone' => '01122334455',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الجيزة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الدقي']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);
        $vendor = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مالك الدقي',
            'vendor_type' => 'individual',
            'verification_status' => 'approved',
            'is_verified' => true,
            'work_phone' => '01066778899',
            'whatsapp' => '01066778899',
        ]);
        $ad = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بالدقي للمعاينة الفورية',
            'description' => 'تواصل مباشر مع المالك بدون وسطاء',
            'price' => 14000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $response = $this->postJson("/api/ads/{$ad->id}/contact", [
            'type' => 'phone',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.phone', '01066778899')
            ->assertJsonPath('data.whatsapp', '01066778899');
    }

    public function test_guest_contact_on_non_active_ad_returns_404(): void
    {
        $owner = User::create([
            'name' => 'مالك إعلان معلق',
            'email' => 'pending-contact-owner@example.com',
            'phone' => '01155556666',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الجيزة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المهندسين']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);
        $pendingAd = Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان قيد المراجعة لا يظهر رقم صاحبه',
            'description' => 'وصف إعلان لم تتم الموافقة عليه بعد',
            'price' => 16000,
            'price_unit' => 'monthly',
            'status' => 'pending',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $this->postJson("/api/ads/{$pendingAd->id}/contact", ['type' => 'phone'])
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_natural_arabic_edge_cases_and_explicit_filter_override(): void
    {
        $owner = User::create([
            'name' => 'مالك متقدم',
            'email' => 'edge-search@example.com',
            'phone' => '01088887777',
            'password' => Hash::make('password123'),
        ]);

        $alexandria = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $smouha = Area::create(['city_id' => $alexandria->id, 'name' => 'سموحة']);
        $badr = Area::create(['city_id' => $alexandria->id, 'name' => 'بدر']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);

        $unfurnishedThreeBr = Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouha->id,
            'title' => 'شقة سوبر لوكس مع مستشفى قريب',
            'description' => 'إطلالة مفتوحة بدون عفش',
            'price' => 14000,
            'price_unit' => 'monthly',
            'bedrooms_count' => 3,
            'is_furnished' => false,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $furnishedThreeBr = Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouha->id,
            'title' => 'شقة عائلية بالتكييفات',
            'description' => 'قريبة من كل الخدمات',
            'price' => 17000,
            'price_unit' => 'monthly',
            'bedrooms_count' => 3,
            'is_furnished' => true,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Unrelated ad mentioning "بدروم" in Badr area must not match Smouha
        Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $badr->id,
            'title' => 'شقة مع بدروم للتخزين',
            'description' => 'في مدينة بدر',
            'price' => 9000,
            'price_unit' => 'monthly',
            'bedrooms_count' => 2,
            'is_furnished' => false,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Negated furnishing + "من 3 غرف" + alef/ya variant "مستشفي" vs "مستشفى"
        $negatedRes = $this->getJson('/api/search?q='.urlencode('شقة غير مفروشة من 3 غرف في سموحة مستشفي'));
        $negatedRes->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.ads.0.id', $unfurnishedThreeBr->id);

        // Explicit price_max=18000 still strips "تحت 20000" & area from natural query
        $overrideRes = $this->getJson('/api/search?price_max=18000&q='.urlencode('عايز شقة مفروشة في سموحة تحت 20000'));
        $overrideRes->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.ads.0.id', $furnishedThreeBr->id);
    }

    public function test_matching_tenants_returns_primitive_invitation_status_and_message(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        $landlord = User::create([
            'name' => 'مالك التطابق',
            'email' => 'landlord-inv@example.com',
            'phone' => '01033334444',
            'password' => Hash::make('password123'),
        ]);
        $tenant = User::create([
            'name' => 'كريم المستأجر',
            'email' => 'tenant-inv@example.com',
            'phone' => '01077778888',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);
        $ad = Ad::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بالمعادي 3 غرف',
            'description' => 'قريبة من المترو والخدمات',
            'price' => 15000,
            'price_unit' => 'monthly',
            'bedrooms_count' => 3,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $profile = TenantMatchProfile::create([
            'user_id' => $tenant->id,
            'marketplace_id' => $marketplace->id,
            'city_id' => $city->id,
            'title' => 'أبحث عن شقة بالمعادي',
            'budget_max' => 18000,
            'bedrooms_min' => 2,
            'is_active' => true,
        ]);

        $service = app(MatchingService::class);
        $service->inviteTenantForAd($ad->id, $profile->id, $landlord->id, 'الموعد المقترح غداً 5 مساءً');

        Sanctum::actingAs($landlord);
        $res = $this->getJson("/api/dashboard/ads/{$ad->id}/matching-tenants");

        $res->assertOk()
            ->assertJsonPath('data.matching_tenants.0.already_invited', true)
            ->assertJsonPath('data.matching_tenants.0.invitation_status', 'sent')
            ->assertJsonPath('data.matching_tenants.0.invitation_message', 'الموعد المقترح غداً 5 مساءً');
    }
}
