<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Models\Ad;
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

class ApiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_api_request_without_json_accept_header_returns_401_json(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        ])->get('/api/dashboard/subscription');

        $response->assertStatus(401)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }

    public function test_non_numeric_api_resource_ids_return_404_json_instead_of_500(): void
    {
        $this->withHeaders(['Accept' => 'text/html'])
            ->get('/api/ads/abc')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json');

        $this->withHeaders(['Accept' => 'text/html'])
            ->get('/api/vendors/not-a-number')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json');

        $this->getJson('/api/ads/999999999999999999999999999')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_static_string_routes_remain_reachable_alongside_numeric_constraints(): void
    {
        $user = User::create([
            'name' => 'مستخدم مسارات ثابتة',
            'email' => 'static-routes@example.com',
            'phone' => '01055443322',
            'password' => Hash::make('password123'),
        ]);

        Sanctum::actingAs($user);

        $this->seed(FeatureFlagSeeder::class);

        $this->getJson('/api/ads/saved-ids')->assertStatus(200);
        $this->getJson('/api/ads/saved-ads')->assertStatus(200);
        $this->getJson('/api/rooms/applications/my')->assertStatus(200);
    }

    public function test_search_validation_returns_arabic_messages_for_invalid_filter_inputs(): void
    {
        $this->getJson('/api/search?area_id=abc&min_rental_months=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['area_id', 'min_rental_months'])
            ->assertJsonPath('errors.area_id.0', 'معرف المنطقة يجب أن يكون رقماً صحيحاً')
            ->assertJsonPath('errors.min_rental_months.0', 'أقل مدة عقد يجب ألا تقل عن شهر واحد');
    }

    public function test_search_accepts_area_min_rental_months_and_price_unit_filters(): void
    {
        $user = User::create([
            'name' => 'معلن بحث تجريبي',
            'email' => 'search-filter@example.com',
            'phone' => '01099887766',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $targetArea = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);
        $otherArea = Area::create(['city_id' => $city->id, 'name' => 'الزمالك']);

        $marketplace = Marketplace::create([
            'name' => 'عقارات سكنية',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);

        $vendorProfile = VendorProfile::create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب اختبار الفلتر',
            'vendor_type' => 'company',
            'verification_status' => 'approved',
            'is_verified' => true,
        ]);

        $matchingMonthlyAd = Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendorProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $targetArea->id,
            'title' => 'شقة شهرية مطابقة بالمعادي',
            'description' => 'شقة للإيجار الشهري بعقد 6 شهور فأكثر',
            'price' => 25000,
            'price_unit' => 'monthly',
            'min_rental_months' => 6,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Daily ad in the same area that should be excluded when price_unit=monthly is set
        Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendorProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $targetArea->id,
            'title' => 'وحدة يومية بالمعادي',
            'description' => 'وحدة إيجار يومي',
            'price' => 3800,
            'price_unit' => 'daily',
            'min_rental_months' => 1,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        // Monthly ad in another area that should be excluded when area_id is set
        Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendorProfile->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $otherArea->id,
            'title' => 'شقة شهرية بالزمالك',
            'description' => 'شقة في منطقة مختلفة',
            'price' => 25000,
            'price_unit' => 'monthly',
            'min_rental_months' => 6,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Available,
        ]);

        $response = $this->getJson(
            "/api/search?city_id={$city->id}&area_id={$targetArea->id}&min_rental_months=6&price_unit=monthly&price_min=20000"
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.ads.0.id', $matchingMonthlyAd->id);
    }

    public function test_api_sanitizes_model_not_found_and_unexpected_errors_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        $user = User::create([
            'name' => 'مستخدم فحص أخطاء',
            'email' => 'sanitized-errors@example.com',
            'phone' => '01033445566',
            'password' => Hash::make('password123'),
        ]);
        Sanctum::actingAs($user);

        // Register temporary test routes to verify exception rendering directly
        \Illuminate\Support\Facades\Route::get('/api/_test/model-missing', static function (): void {
            Ad::query()->findOrFail(999999999);
        });
        \Illuminate\Support\Facades\Route::get('/api/_test/unexpected-boom', static function (): void {
            throw new \RuntimeException('Sensitive internal stack details d:\secret\path');
        });

        $notFoundResponse = $this->getJson('/api/_test/model-missing');
        $notFoundResponse->assertStatus(404)
            ->assertJson([
                'status' => false,
                'message' => 'العنصر المطلوب غير موجود.',
            ]);
        $this->assertStringNotContainsString('App\\Models\\Ad', (string) $notFoundResponse->getContent());

        $errorResponse = $this->getJson('/api/_test/unexpected-boom');
        $errorResponse->assertStatus(500)
            ->assertJson([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع، يرجى المحاولة مرة أخرى لاحقاً.',
            ]);
        $this->assertStringNotContainsString('Sensitive internal stack details', (string) $errorResponse->getContent());
    }

    public function test_unknown_web_routes_return_404_while_known_spa_routes_return_200(): void
    {
        $this->get('/xyz-nonexistent-page-qa')->assertStatus(404);
        $this->get('/ar/xyz-nonexistent-page-qa')->assertStatus(404);

        foreach (['/', '/search', '/matching', '/ads/1', '/m/real-estate', '/ar/search', '/dashboard/ads', '/reset-password/sample-token'] as $path) {
            $this->get($path)->assertStatus(200);
        }
    }
}
