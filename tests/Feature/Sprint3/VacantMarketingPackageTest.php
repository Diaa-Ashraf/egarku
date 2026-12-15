<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint3;

use App\Enums\AvailabilityStatus;
use App\Enums\FeatureFlagStatus;
use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\FeatureFlag;
use App\Models\MarketingPackageOrder;
use App\Models\Marketplace;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\MarketingOrderService;
use App\Services\PaymentService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VacantMarketingPackageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, otherUser: User, ad: Ad}
     */
    private function seedMarketingContext(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $owner = User::create([
            'name' => 'صاحب الوحدة',
            'phone' => '01088880001',
            'email' => 'marketing-owner@example.com',
            'password' => Hash::make('password123'),
        ]);

        $otherUser = User::create([
            'name' => 'مستخدم آخر',
            'phone' => '01088880002',
            'email' => 'marketing-other@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الزمالك']);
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

        $ad = Ad::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بالزمالك تطل على النيل',
            'description' => 'جاهزة للتسويق والتأجير السريع',
            'price' => 32000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);

        return compact('owner', 'otherUser', 'ad');
    }

    public function test_catalog_hides_rent_in_7_days_while_waitlisted_and_shows_when_live(): void
    {
        $this->seedMarketingContext();

        $catalogResponse = $this->getJson('/api/marketing-orders/catalog');
        $catalogResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'data.packages');

        $codes = collect($catalogResponse->json('data.packages'))->pluck('code')->all();
        $this->assertSame([
            MarketingPackageCode::VacantBoostBasic->value,
            MarketingPackageCode::VacantBoostPro->value,
        ], $codes);

        FeatureFlag::where('key', 'rent_in_7_days')->firstOrFail()->update([
            'status' => FeatureFlagStatus::Live,
        ]);

        $liveCatalog = $this->getJson('/api/marketing-orders/catalog');
        $liveCatalog->assertOk()->assertJsonCount(3, 'data.packages');
    }

    public function test_creating_marketing_order_computes_price_blocks_duplicates_and_activates_on_manual_payment(): void
    {
        $ctx = $this->seedMarketingContext();
        Sanctum::actingAs($ctx['owner']);

        // Gate rent_in_7_days while waitlisted
        $this->postJson('/api/marketing-orders', [
            'ad_id' => $ctx['ad']->id,
            'package_code' => MarketingPackageCode::RentIn7Days->value,
            'method' => 'cash',
        ])->assertStatus(403)
            ->assertJsonPath('message', 'باقة شقتك بتتأجر في 7 أيام غير مفعّلة حالياً');

        // Create VacantBoostPro (1199) + photography (350) + social_push (250) = 1799
        \Illuminate\Support\Facades\Storage::fake('public');
        $createResponse = $this->post('/api/marketing-orders', [
            'ad_id' => $ctx['ad']->id,
            'package_code' => MarketingPackageCode::VacantBoostPro->value,
            'addons' => ['photography', 'social_push'],
            'method' => 'instapay',
            'proof_image' => \Illuminate\Http\UploadedFile::fake()->image('marketing-proof.jpg'),
            'notes' => 'يفضل التصوير صباحاً',
        ], ['Accept' => 'application/json']);

        $createResponse->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.order.status', MarketingOrderStatus::PendingPayment->value)
            ->assertJsonPath('data.order.upfront_amount', '1799.00')
            ->assertJsonPath('data.payment.method', 'instapay');

        $orderId = (int) $createResponse->json('data.order.id');
        $order = MarketingPackageOrder::findOrFail($orderId);
        $transaction = Transaction::findOrFail($order->transaction_id);

        $this->assertSame(MarketingPackageOrder::class, $transaction->payable_type);
        $this->assertSame($order->id, $transaction->payable_id);
        $this->assertSame('vacant_marketing', $transaction->type);

        // Duplicate active order on same ad is blocked
        $this->postJson('/api/marketing-orders', [
            'ad_id' => $ctx['ad']->id,
            'package_code' => MarketingPackageCode::VacantBoostBasic->value,
            'method' => 'cash',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'يوجد طلب باقة تسويق نشط بالفعل لهذه الوحدة');

        // Confirm payment via PaymentService::confirmManual
        app(PaymentService::class)->confirmManual($transaction->id);

        $order->refresh();
        $ad = $ctx['ad']->fresh();

        $this->assertNotNull($transaction->proof_image);
        $this->assertSame(MarketingOrderStatus::Paid, $order->status);
        $this->assertTrue($ad->is_featured);
        $this->assertNotNull($ad->featured_until);

        $paymentNotif = UserNotification::where('user_id', $ctx['owner']->id)
            ->where('type', UserNotification::TYPE_PAYMENT_CONFIRMED)
            ->first();
        $this->assertNotNull($paymentNotif);

        // Updating order status to Leased marks ad as rented & notifies landlord
        app(MarketingOrderService::class)->updateStatus($order, MarketingOrderStatus::Leased);
        $this->assertSame(AvailabilityStatus::Rented, $ctx['ad']->fresh()->availability_status);

        // Ownership checks on list/show endpoints
        $this->getJson('/api/dashboard/marketing-orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/dashboard/marketing-orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.status', MarketingOrderStatus::Leased->value);

        Sanctum::actingAs($ctx['otherUser']);
        $this->getJson("/api/dashboard/marketing-orders/{$order->id}")
            ->assertStatus(403);
    }
}
