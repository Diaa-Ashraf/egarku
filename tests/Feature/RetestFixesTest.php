<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use App\Helpers\StorageUrlHelper;
use App\Interfaces\Services\DashboardServiceInterface;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\FeaturedPurchase;
use App\Models\MarketingPackageOrder;
use App\Models\Marketplace;
use App\Models\MarketplaceField;
use App\Models\ServicePrice;
use App\Models\Setting;
use App\Models\TenantMatchProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\AdService;
use App\Services\ChatService;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RetestFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_ad_accepts_string_keyed_and_numeric_dynamic_fields(): void
    {
        Storage::fake('public');

        $owner = User::create([
            'name' => 'معلن الحقول',
            'email' => 'fields-owner@example.com',
            'phone' => '01011223344',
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
        $floorField = MarketplaceField::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'الدور',
            'key' => 'floor',
            'type' => 'text',
            'sort_order' => 1,
        ]);
        $viewField = MarketplaceField::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'الإطلالة',
            'key' => 'view',
            'type' => 'text',
            'sort_order' => 2,
        ]);

        $adData = app(AdService::class)->store([
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بحقول ديناميكية في المعادي',
            'description' => 'وصف تفصيلي للشقة لا يقل عن ثلاثين حرفاً مع كامل المزايا المتاحة',
            'price' => 15000,
            'price_unit' => 'monthly',
            'fields' => [
                'floor' => '3',
                (string) $viewField->id => 'شارع رئيسي',
                'non_existent_key' => 'ignore_me',
            ],
            'images' => [
                UploadedFile::fake()->image('p1.jpg'),
                UploadedFile::fake()->image('p2.jpg'),
                UploadedFile::fake()->image('p3.jpg'),
            ],
        ], $owner->id);

        $createdAdId = (int) $adData['ad']->id;

        $this->assertDatabaseHas('ad_field_values', [
            'ad_id' => $createdAdId,
            'field_id' => $floorField->id,
            'value' => '3',
        ]);
        $this->assertDatabaseHas('ad_field_values', [
            'ad_id' => $createdAdId,
            'field_id' => $viewField->id,
            'value' => 'شارع رئيسي',
        ]);

        app(AdService::class)->update($createdAdId, [
            'fields' => [
                'floor' => '5',
                (string) $viewField->id => 'حديقة',
            ],
        ], $owner->id);

        $this->assertDatabaseHas('ad_field_values', [
            'ad_id' => $createdAdId,
            'field_id' => $floorField->id,
            'value' => '5',
        ]);
        $this->assertDatabaseHas('ad_field_values', [
            'ad_id' => $createdAdId,
            'field_id' => $viewField->id,
            'value' => 'حديقة',
        ]);
    }

    public function test_confirming_featured_and_vacant_marketing_transactions_activates_services(): void
    {
        $owner = User::create([
            'name' => 'معلن الخدمات',
            'email' => 'services-owner@example.com',
            'phone' => '01022334455',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'سموحة']);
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
            'display_name' => 'مكتب سموحة',
            'vendor_type' => 'company',
            'verification_status' => 'approved',
            'is_verified' => true,
        ]);

        $adOne = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'وحدة للتمييز الفردي',
            'description' => 'وصف وحدة مميزة في سموحة',
            'price' => 15000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $adTwo = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'وحدة لباقة التسويق السريع',
            'description' => 'وصف وحدة لباقة التسويق في سموحة',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $paymentService = app(PaymentServiceInterface::class);

        $featuredPrice = ServicePrice::create([
            'service_type' => 'feature_ad',
            'duration_days' => 7,
            'price' => 50,
            'is_active' => true,
        ]);

        $featuredResult = $paymentService->purchaseService([
            'service_type' => 'feature_ad',
            'service_price_id' => $featuredPrice->id,
            'ad_id' => $adOne->id,
            'method' => 'vodafone_cash',
        ], $owner->id);

        $this->assertStringNotContainsString('وإيصال التحويل', $featuredResult['message']);

        $paymentService->confirmManual((int) $featuredResult['transaction_id']);

        $this->assertTrue((bool) $adOne->fresh()->is_featured);
        $this->assertNotNull($adOne->fresh()->featured_until);
        $this->assertSame(1, FeaturedPurchase::where('ad_id', $adOne->id)->count());

        $marketingOrder = MarketingPackageOrder::create([
            'ad_id' => $adTwo->id,
            'vendor_profile_id' => $vendor->id,
            'user_id' => $owner->id,
            'package_code' => MarketingPackageCode::VacantBoostBasic->value,
            'pricing_model' => 'upfront',
            'upfront_amount' => 499,
            'status' => MarketingOrderStatus::PendingPayment->value,
        ]);

        $marketingTx = Transaction::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'ad_id' => $adTwo->id,
            'payable_type' => MarketingPackageOrder::class,
            'payable_id' => $marketingOrder->id,
            'amount' => 499,
            'type' => 'vacant_marketing',
            'method' => 'instapay',
            'status' => 'pending',
        ]);

        $paymentService->confirmManual((int) $marketingTx->id);

        $this->assertTrue((bool) $adTwo->fresh()->is_featured);
        $this->assertSame(MarketingOrderStatus::Paid, $marketingOrder->fresh()->status);
        $this->assertSame('completed', $marketingTx->fresh()->status);
        $this->assertDatabaseHas('featured_purchases', [
            'ad_id' => $adTwo->id,
            'vendor_profile_id' => $vendor->id,
        ]);

        // Confirming an already completed transaction must be rejected.
        $reconfirmFailed = false;
        try {
            $paymentService->confirmManual((int) $marketingTx->id);
        } catch (\Exception) {
            $reconfirmFailed = true;
        }
        $this->assertTrue($reconfirmFailed);

        // Unconfigured Fawry gateway must fail with 422 rather than calling external APIs.
        config(['services.fawry.merchant_code' => '', 'services.fawry.secure_key' => '', 'services.fawry.base_url' => '']);
        $fawryRejectedCode = null;
        try {
            $paymentService->purchaseService([
                'service_type' => 'feature_ad',
                'service_price_id' => $featuredPrice->id,
                'ad_id' => $adOne->id,
                'method' => 'fawry',
            ], $owner->id);
        } catch (\Exception $e) {
            $fawryRejectedCode = $e->getCode();
        }
        $this->assertSame(422, $fawryRejectedCode);
    }

    public function test_matching_excludes_extreme_over_budget_daily_chalet(): void
    {
        $landlord = User::create([
            'name' => 'مالك شاليه',
            'email' => 'chalet-owner@example.com',
            'phone' => '01033445566',
            'password' => Hash::make('password123'),
        ]);
        $tenant = User::create([
            'name' => 'باحث عن شقة',
            'email' => 'budget-tenant@example.com',
            'phone' => '01077889900',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'سموحة']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شاليهات',
            'slug' => 'chalets',
        ]);

        // 3,800/day = 114,000/month — exceeds 12,000/month by 9.5x
        Ad::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شاليه يومي فاخر',
            'description' => 'إيجار يومي على البحر',
            'price' => 3800,
            'price_unit' => 'daily',
            'bedrooms_count' => 2,
            'is_furnished' => true,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $profile = TenantMatchProfile::create([
            'user_id' => $tenant->id,
            'marketplace_id' => $marketplace->id,
            'city_id' => $city->id,
            'title' => 'شقة مفروشة تحت 12 ألف',
            'budget_max' => 12000,
            'price_unit' => 'monthly',
            'bedrooms_min' => 2,
            'is_furnished' => true,
            'is_active' => true,
        ]);

        $result = app(MatchingService::class)->getTopMatchesForProfile($profile->id, $tenant->id);

        $this->assertCount(0, $result['matches']);
    }

    public function test_vendor_ai_advisor_compares_market_prices_and_handles_zero_views(): void
    {
        Setting::set('ai_enabled', false);

        $vendorUser = User::create([
            'name' => 'معلن استشاري',
            'email' => 'advisor-vendor@example.com',
            'phone' => '01099881122',
            'password' => Hash::make('password123'),
        ]);
        $competitorUser = User::create([
            'name' => 'معلن منافس',
            'email' => 'advisor-comp@example.com',
            'phone' => '01099881133',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $smouha = Area::create(['city_id' => $city->id, 'name' => 'سموحة']);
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

        Ad::create([
            'user_id' => $vendorUser->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouha->id,
            'title' => 'شقتي في سموحة',
            'description' => 'شقة ثلاث غرف تشطيب حديث',
            'price' => 15000,
            'price_unit' => 'monthly',
            'views_count' => 0,
            'contacts_count' => 0,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        Ad::create([
            'user_id' => $competitorUser->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouha->id,
            'title' => 'شقة مقارنة في سموحة',
            'description' => 'شقة مماثلة قريبة من النادي',
            'price' => 16000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $chatService = app(ChatService::class);

        $pricingReply = $chatService->vendorAnalytics('ايه رأيك في سعر إيجاري مقارنة بالسوق في سموحة؟', $vendorUser->id);
        $this->assertStringContainsString('مقارنة أسعار وحداتك بمتوسط السوق', $pricingReply['reply']);
        $this->assertStringContainsString('سموحة', $pricingReply['reply']);

        $generalReply = $chatService->vendorAnalytics('ملخص حسابي', $vendorUser->id);
        $this->assertStringNotContainsString('أداؤك متوازن', $generalReply['reply']);
        $this->assertStringContainsString('0 مشاهدة', $generalReply['reply']);
    }

    public function test_dashboard_reports_accurate_monthly_usage_from_ads(): void
    {
        $owner = User::create([
            'name' => 'معلن الاستخدام',
            'email' => 'usage-owner@example.com',
            'phone' => '01055667788',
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
            'display_name' => 'مكتب الدقي',
            'vendor_type' => 'company',
            'verification_status' => 'approved',
            'is_verified' => true,
        ]);

        Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان مميز نشط',
            'description' => 'وصف إعلان مميز في الدقي',
            'price' => 14000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'is_featured' => true,
            'featured_until' => now()->addDays(7),
            'availability_status' => AvailabilityStatus::Available,
        ]);

        Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان قيد المراجعة',
            'description' => 'وصف إعلان قيد المراجعة في الدقي',
            'price' => 11000,
            'price_unit' => 'monthly',
            'status' => 'pending',
            'is_featured' => false,
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $dashboardService = app(DashboardServiceInterface::class);
        $stats = $dashboardService->getStats($owner->id);
        $subscription = $dashboardService->getSubscription($owner->id);

        $this->assertSame(2, $stats['usage']->ads_count);
        $this->assertSame(1, $stats['usage']->featured_count);
        $this->assertSame(2, $subscription['usage']->ads_count);
        $this->assertSame(1, $subscription['usage']->featured_count);
    }

    public function test_storage_url_helper_resolves_seed_ad_images_and_public_images_without_404(): void
    {
        $this->assertFileExists(public_path('images/seed-ads/unit-01.webp'));
        $this->assertFileExists(public_path('images/seed-ads/unit-12.webp'));
        $this->assertFileExists(public_path('images/seed-ads/gallery-06.webp'));

        $this->assertSame('/images/seed-ads/unit-01.webp', StorageUrlHelper::url('images/seed-ads/unit-01.webp'));
        $this->assertSame('/images/seed-ads/unit-01.webp', StorageUrlHelper::url('/images/seed-ads/unit-01.webp'));

        $resolvedSeedUrl = StorageUrlHelper::url('ads/unit-01.webp');
        $expected = is_file(public_path('storage/ads/unit-01.webp'))
            ? '/storage/ads/unit-01.webp'
            : '/images/seed-ads/unit-01.webp';
        $this->assertSame($expected, $resolvedSeedUrl);

        $this->assertSame('/storage/ads/non-existent-999.webp', StorageUrlHelper::url('ads/non-existent-999.webp'));
    }

    public function test_purchase_service_requires_and_stores_manual_proof_image(): void
    {
        Storage::fake('public');

        $owner = User::create([
            'name' => 'معلن الإيصال',
            'email' => 'proof-owner@example.com',
            'phone' => '01066778899',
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
        $vendor = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب الإيصال',
            'vendor_type' => 'company',
            'verification_status' => 'approved',
            'is_verified' => true,
        ]);
        $ad = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة لاختبار إيصال الدفع',
            'description' => 'وصف تفصيلي لشقة مميزة في المعادي',
            'price' => 12000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);
        $price = ServicePrice::create([
            'service_type' => 'feature_ad',
            'duration_days' => 7,
            'price' => 50,
            'is_active' => true,
        ]);

        Sanctum::actingAs($owner);

        // Missing proof_image on instapay must fail validation (422)
        $this->postJson('/api/services/purchase', [
            'service_type' => 'feature_ad',
            'service_price_id' => $price->id,
            'ad_id' => $ad->id,
            'method' => 'instapay',
        ])->assertStatus(422)->assertJsonValidationErrors(['proof_image']);

        // Uploading proof_image persists the file path on Transaction
        $res = $this->post('/api/services/purchase', [
            'service_type' => 'feature_ad',
            'service_price_id' => $price->id,
            'ad_id' => $ad->id,
            'method' => 'instapay',
            'proof_image' => UploadedFile::fake()->image('receipt.jpg'),
        ], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJsonPath('data.method', 'instapay')
            ->assertJsonMissingPath('data.payment_details.vodafone_cash');
        $this->assertArrayHasKey('instapay', (array) $res->json('data.payment_details'));

        $txId = (int) $res->json('data.transaction_id');
        $tx = Transaction::findOrFail($txId);
        $this->assertNotNull($tx->proof_image);
        Storage::disk('public')->assertExists((string) $tx->proof_image);
    }

    public function test_smart_search_excludes_over_budget_daily_chalet_from_monthly_budget_fallback(): void
    {
        Setting::set('ai_enabled', false, 'ai');

        $owner = User::create([
            'name' => 'مالك الإسكندرية',
            'email' => 'alex-owner@example.com',
            'phone' => '01044556677',
            'password' => Hash::make('password123'),
        ]);
        $city = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'سان ستيفانو']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شاليهات',
            'slug' => 'chalets',
        ]);

        // 3,800/day = 114,000/month — exceeds 10,000/month budget by >11x
        Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شاليه يومي بسعر 3800',
            'description' => 'شاليه بحري فاخر بالإيجار اليومي',
            'price' => 3800,
            'price_unit' => 'daily',
            'property_type' => 'chalet',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // 9,500/month — genuine match inside 10,000/month budget
        $monthlyAd = Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة شهرية 9500',
            'description' => 'شقة ثلاث غرف قريبة من البحر',
            'price' => 9500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $res = app(ChatService::class)->smartSearch(
            'عايز شقة في الإسكندرية بميزانية 10000 في الشهر',
            $marketplace->id,
            $city->id
        );

        $returnedIds = collect($res['ads'])->pluck('id')->all();
        $this->assertContains($monthlyAd->id, $returnedIds);
        $this->assertCount(1, $returnedIds);
        $this->assertStringContainsString('ج.م / شهر', (string) $res['reply']);
    }
}
