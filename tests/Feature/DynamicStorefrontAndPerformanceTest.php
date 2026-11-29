<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Amenity;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\MarketplaceField;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RealEstateMarketplaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DynamicStorefrontAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_estate_marketplace_seeder_is_idempotent_and_non_destructive(): void
    {
        $user = User::create([
            'name' => 'مالك تجريبي',
            'email' => 'owner-preserve@example.com',
            'phone' => '01012345678',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);

        $this->seed(RealEstateMarketplaceSeeder::class);

        $marketplace = Marketplace::query()->firstWhere('slug', 'real-estate');
        $category = Category::query()->where('marketplace_id', $marketplace->id)->firstOrFail();

        $existingAd = Ad::create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان حي لا يجب حذفه',
            'description' => 'وصف حقيقي لاختبار عدم حذف البيانات عند إعادة تشغيل السيدر.',
            'price' => 15000,
            'status' => 'active',
        ]);

        // Re-running seeder must preserve live ads and avoid duplicates
        $this->seed(RealEstateMarketplaceSeeder::class);

        $this->assertDatabaseHas('ads', ['id' => $existingAd->id]);
        $this->assertSame(9, Category::query()->where('marketplace_id', $marketplace->id)->count());
        $this->assertSame(10, MarketplaceField::query()->where('marketplace_id', $marketplace->id)->count());
        $this->assertSame(18, Amenity::query()->where('marketplace_id', $marketplace->id)->count());
        $this->assertNotNull(Setting::query()->firstWhere('key', 'contact_email'));
    }

    public function test_home_bootstrap_hydration_setting_invalidation_and_public_cache_headers_work(): void
    {
        $this->seed(RealEstateMarketplaceSeeder::class);

        $user = User::create([
            'name' => 'معلن عقارات',
            'email' => 'vendor-home@example.com',
            'phone' => '01099887766',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الجيزة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الشيخ زايد']);
        $marketplace = Marketplace::query()->firstWhere('slug', 'real-estate');
        $category = Category::query()->where('marketplace_id', $marketplace->id)->firstOrFail();

        Ad::create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'فيلا للإيجار في الشيخ زايد',
            'description' => 'وصف تفصيلي للفيلا للتأكد من ظهور المحافظات الحقيقية في الصفحة الرئيسية.',
            'price' => 35000,
            'status' => 'active',
        ]);

        // Cold request warms caches; warm request must run zero DB queries for homepage HTML
        $this->get('/')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $webResponse = $this->get('/');
        $warmQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $webResponse->assertOk()
            ->assertSee('__EJARKU_BOOTSTRAP__', false)
            ->assertSee('عقارات سكنية وتجارية', false)
            ->assertSee('الجيزة', false)
            ->assertSee('<link rel="icon" href="/images/logo.webp">', false);
        $this->assertCount(0, $warmQueries);

        // Whitespace-only favicon falls back to site_logo automatically across SPA + Admin
        Setting::set('contact_email', 'support@ejarku.com', 'general');
        Setting::set('site_logo', 'settings/logos/brand-logo.webp', 'branding');
        Setting::set('site_favicon', '   ', 'branding');

        $this->get('/')
            ->assertOk()
            ->assertSee('support@ejarku.com', false)
            ->assertSee('<link rel="icon" href="/storage/settings/logos/brand-logo.webp">', false)
            ->assertSee('<link rel="apple-touch-icon" href="/storage/settings/logos/brand-logo.webp">', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('/storage/settings/logos/brand-logo.webp', false);

        // Explicit site_favicon overrides site_logo when present
        Setting::set('site_favicon', 'settings/logos/brand-favicon.png', 'branding');
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="/storage/settings/logos/brand-favicon.png">', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('/storage/settings/logos/brand-favicon.png', false);

        // Guest API response carries public CDN/browser cache headers and real top_cities
        $guestHome = $this->getJson('/api/home');
        $guestHome->assertOk()
            ->assertJsonPath('data.top_cities.0.name', 'الجيزة')
            ->assertJsonPath('data.top_cities.0.ads_count', 1);

        $cacheControl = (string) $guestHome->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('s-maxage=300', $cacheControl);

        // Non-200 & Authorization header requests must NEVER be publicly cached
        $notFoundMarket = $this->getJson('/api/marketplace/does-not-exist');
        $notFoundMarket->assertStatus(404);
        $this->assertStringContainsString('no-store', (string) $notFoundMarket->headers->get('Cache-Control'));

        $basicAuthMarkets = $this->withHeaders(['Authorization' => 'Basic dGVzdDp0ZXN0'])
            ->getJson('/api/marketplaces');
        $basicAuthMarkets->assertOk();
        $this->assertStringContainsString('no-store', (string) $basicAuthMarkets->headers->get('Cache-Control'));

        Sanctum::actingAs($user);
        $authMarkets = $this->getJson('/api/marketplaces');
        $authMarkets->assertOk();
        $this->assertStringContainsString('no-store', (string) $authMarkets->headers->get('Cache-Control'));
    }
}
