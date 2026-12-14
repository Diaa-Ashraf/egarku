<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint0;

use App\Enums\AvailabilityStatus;
use App\Enums\ContractPaymentStatus;
use App\Enums\ContractPaymentType;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\FinishingType;
use App\Enums\PropertyType;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\ContractPayment;
use App\Models\Marketplace;
use App\Models\RentalContract;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoreSpineSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{landlord: User, tenant: User, marketplace: Marketplace, category: Category, area: Area}
     */
    private function seedBaseEntities(): array
    {
        $landlord = User::create([
            'name' => 'المالك محمد',
            'phone' => '01000000001',
            'email' => 'landlord@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'المستأجر كريم',
            'phone' => '01000000002',
            'email' => 'tenant@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'مدينة نصر']);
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

        return compact('landlord', 'tenant', 'marketplace', 'category', 'area');
    }

    public function test_ad_generates_unique_share_slug_casts_smart_fields_and_filters_availability(): void
    {
        $base = $this->seedBaseEntities();

        $availableAd = Ad::create([
            'user_id' => $base['landlord']->id,
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'شقة سوبر لوكس 3 غرف بالتجمع',
            'description' => 'شقة مفروشة بالكامل قريبة من الخدمات',
            'price' => 18000,
            'weekly_price' => 5500,
            'price_unit' => 'monthly',
            'status' => 'active',
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'bathrooms_count' => 2,
            'area_sqm' => 165,
            'finishing_type' => FinishingType::SuperLux->value,
            'is_furnished' => true,
            'min_rental_months' => 6,
            'pets_allowed' => true,
            'has_parking' => true,
            'ownership_verified' => true,
            'is_b2b_ready' => true,
            'available_from' => '2026-12-01',
            'available_to' => '2027-12-01',
        ]);

        $rentedAd = Ad::create([
            'user_id' => $base['landlord']->id,
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'شقة مؤجرة بالفعل',
            'description' => 'وصف الشقة المؤجرة',
            'price' => 14000,
            'status' => 'active',
            'availability_status' => AvailabilityStatus::Rented,
        ]);

        $this->assertNotEmpty($availableAd->share_slug);
        $this->assertNotEmpty($rentedAd->share_slug);
        $this->assertNotSame($availableAd->share_slug, $rentedAd->share_slug);

        $fresh = $availableAd->fresh();
        $this->assertSame(AvailabilityStatus::Available, $fresh->availability_status);
        $this->assertSame('2026-12-01', $fresh->available_from->format('Y-m-d'));
        $this->assertSame('2027-12-01', $fresh->available_to->format('Y-m-d'));
        $this->assertTrue($fresh->is_furnished);
        $this->assertTrue($fresh->pets_allowed);
        $this->assertTrue($fresh->has_parking);
        $this->assertTrue($fresh->ownership_verified);
        $this->assertTrue($fresh->is_b2b_ready);
        $this->assertSame('5500.00', $fresh->weekly_price);
        $this->assertSame(3, $fresh->bedrooms_count);
        $this->assertSame(PropertyType::Apartment->value, $fresh->property_type);
        $this->assertSame(FinishingType::SuperLux->value, $fresh->finishing_type);

        $availableIds = Ad::query()->available()->pluck('id')->all();
        $this->assertContains($availableAd->id, $availableIds);
        $this->assertNotContains($rentedAd->id, $availableIds);
    }

    public function test_rental_contract_payments_polymorphic_transactions_and_string_notifications(): void
    {
        $base = $this->seedBaseEntities();

        $ad = Ad::create([
            'user_id' => $base['landlord']->id,
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'غرفة مفروشة في شقة راقية',
            'description' => 'غرفة خاصة بحمام مستقل',
            'price' => 6000,
            'status' => 'active',
        ]);

        $contract = RentalContract::create([
            'contract_type' => ContractType::RoomShare,
            'ad_id' => $ad->id,
            'landlord_id' => $base['landlord']->id,
            'tenant_id' => $base['tenant']->id,
            'billing_cycle' => 'monthly',
            'rent_amount' => 6000,
            'deposit_amount' => 6000,
            'platform_fee_amount' => 300,
            'start_date' => '2026-12-01',
            'end_date' => '2027-06-01',
            'status' => ContractStatus::Active,
            'terms_snapshot' => ['utilities_included' => true],
        ]);

        $this->assertMatchesRegularExpression('/^EJK-\d{4}-[A-Z0-9]{6}$/', $contract->contract_number);

        $transaction = Transaction::create([
            'user_id' => $base['tenant']->id,
            'ad_id' => $ad->id,
            'payable_type' => RentalContract::class,
            'payable_id' => $contract->id,
            'amount' => 6300,
            'type' => 'room_contract_deposit',
            'method' => 'paymob',
            'status' => 'completed',
        ]);

        $payment = ContractPayment::create([
            'contract_id' => $contract->id,
            'payer_id' => $base['tenant']->id,
            'payment_type' => ContractPaymentType::Deposit,
            'due_date' => '2026-12-01',
            'amount' => 6000,
            'paid_amount' => 6000,
            'paid_at' => now(),
            'status' => ContractPaymentStatus::Paid,
            'transaction_id' => $transaction->id,
        ]);

        $this->assertSame($contract->id, $payment->contract->id);
        $this->assertSame($contract->id, $transaction->fresh()->payable->id);
        $this->assertCount(1, $contract->transactions);
        $this->assertCount(1, $ad->contracts);

        $matchNotif = UserNotification::send([
            'user_id' => $base['tenant']->id,
            'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
            'title' => 'عقار مطابق لطلبك',
            'body' => 'تم نشر وحدة مطابقة بنسبة 92%',
            'related_id' => $ad->id,
            'related_type' => Ad::class,
        ]);

        $contractNotif = UserNotification::send([
            'user_id' => $base['landlord']->id,
            'type' => UserNotification::TYPE_CONTRACT_UPDATE,
            'title' => 'توقيع عقد جديد',
            'body' => "تم توقيع العقد {$contract->contract_number}",
            'related_id' => $contract->id,
            'related_type' => RentalContract::class,
        ]);

        $this->assertSame(UserNotification::TYPE_PROPERTY_MATCH_ALERT, $matchNotif->type);
        $this->assertSame(UserNotification::TYPE_CONTRACT_UPDATE, $contractNotif->type);
    }

    public function test_post_ads_endpoint_supports_optional_smart_fields_and_backward_compatibility(): void
    {
        Storage::fake('public');
        $base = $this->seedBaseEntities();
        Sanctum::actingAs($base['landlord']);

        $fakeImages = [
            UploadedFile::fake()->image('room-1.jpg', 800, 600),
            UploadedFile::fake()->image('room-2.jpg', 800, 600),
            UploadedFile::fake()->image('room-3.jpg', 800, 600),
        ];

        // Backward compatible payload without new smart fields (meets quality checklist)
        $legacyResponse = $this->post('/api/ads', [
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'شقة تقليدية بدون حقول ذكية',
            'description' => 'شقة بموقع مميز جداً في مدينة نصر وقريبة من كل الخدمات الأساسية والمواصلات.',
            'price' => 12000,
            'price_unit' => 'monthly',
            'images' => $fakeImages,
        ], ['Accept' => 'application/json']);

        $legacyResponse->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.ad.availability_status', AvailabilityStatus::Available->value);

        $this->assertNotEmpty($legacyResponse->json('data.ad.share_slug'));

        // Full smart-filter payload
        $smartResponse = $this->post('/api/ads', [
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'شقة ذكية جاهزة للشركات',
            'description' => 'شقة تشطيب سوبر لوكس ومفروشة بالكامل ومجهزة لسكن الشركات والموظفين.',
            'price' => 22000,
            'weekly_price' => 6500,
            'price_unit' => 'monthly',
            'available_from' => '2026-12-15',
            'available_to' => '2027-12-15',
            'property_type' => PropertyType::Apartment->value,
            'bedrooms_count' => 3,
            'bathrooms_count' => 2,
            'area_sqm' => 180,
            'finishing_type' => FinishingType::FurnishedModern->value,
            'is_furnished' => true,
            'min_rental_months' => 3,
            'pets_allowed' => false,
            'has_parking' => true,
            'is_b2b_ready' => true,
            'virtual_tour_url' => 'https://my.matterport.com/show/?m=test360',
            'images' => [
                UploadedFile::fake()->image('smart-1.jpg', 800, 600),
                UploadedFile::fake()->image('smart-2.jpg', 800, 600),
                UploadedFile::fake()->image('smart-3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json']);

        $smartResponse->assertStatus(201)
            ->assertJsonPath('data.ad.property_type', PropertyType::Apartment->value)
            ->assertJsonPath('data.ad.bedrooms_count', 3)
            ->assertJsonPath('data.ad.has_parking', true)
            ->assertJsonPath('data.ad.is_b2b_ready', true)
            ->assertJsonPath('data.ad.virtual_tour_url', 'https://my.matterport.com/show/?m=test360');

        $smartAdId = (int) $smartResponse->json('data.ad.id');
        $smartShareSlug = (string) $smartResponse->json('data.ad.share_slug');

        // Reject unsafe or non-HTTPS virtual tour URLs on store & update
        $this->post('/api/ads', [
            'marketplace_id' => $base['marketplace']->id,
            'category_id' => $base['category']->id,
            'area_id' => $base['area']->id,
            'title' => 'شقة برابط جولة غير آمن',
            'description' => 'شقة تجربة للتحقق من رفض الروابط غير المشفرة في الجولة الافتراضية.',
            'price' => 15000,
            'virtual_tour_url' => 'http://insecure.example.com/tour',
            'images' => [
                UploadedFile::fake()->image('unsafe-1.jpg', 800, 600),
                UploadedFile::fake()->image('unsafe-2.jpg', 800, 600),
                UploadedFile::fake()->image('unsafe-3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['virtual_tour_url']);

        $this->putJson("/api/ads/{$smartAdId}", [
            'virtual_tour_url' => 'http://bad-update.example.com/tour',
        ])->assertStatus(422)->assertJsonValidationErrors(['virtual_tour_url']);

        $this->putJson("/api/ads/{$smartAdId}", [
            'virtual_tour_url' => 'https://kuula.co/share/collection/updated360',
        ])->assertOk()->assertJsonPath('data.virtual_tour_url', 'https://kuula.co/share/collection/updated360');

        Ad::query()->whereKey($smartAdId)->update(['status' => 'active']);

        $this->getJson("/api/ads/{$smartAdId}")
            ->assertOk()
            ->assertJsonPath('data.ad.virtual_tour_url', 'https://kuula.co/share/collection/updated360');

        $this->getJson("/api/u/{$smartShareSlug}")
            ->assertOk()
            ->assertJsonPath('data.ad.virtual_tour_url', 'https://kuula.co/share/collection/updated360');
    }
}
