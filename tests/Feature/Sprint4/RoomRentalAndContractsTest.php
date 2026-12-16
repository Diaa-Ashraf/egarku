<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint4;

use App\Enums\ContractPaymentStatus;
use App\Enums\ContractPaymentType;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\CreditScoreEventType;
use App\Enums\GenderPreference;
use App\Enums\RoomApplicationStatus;
use App\Enums\RoomType;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\ContractPayment;
use App\Models\FeatureFlag;
use App\Models\Marketplace;
use App\Models\RentalContract;
use App\Models\User;
use App\Services\CreditScoreService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoomRentalAndContractsTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoomScenario(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $host = User::create([
            'name' => 'مضيف الغرفة',
            'phone' => '01011110001',
            'email' => 'host-room@example.com',
            'password' => Hash::make('password123'),
        ]);

        $applicant = User::create([
            'name' => 'المستأجر أحمد',
            'phone' => '01011110002',
            'email' => 'tenant-room@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'مدينة نصر']);
        $marketplace = Marketplace::create(['name' => 'سكن', 'slug' => 'housing-s4']);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'غرف مشتركة',
            'slug' => 'rooms-s4',
        ]);

        $ad = Ad::create([
            'user_id' => $host->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة خاصة مفروشة في مدينة نصر',
            'share_slug' => 'private-room-nasr-city-s4',
            'description' => 'غرفة هادئة قريبة من المترو والجامعة.',
            'price' => 4000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);

        return compact('host', 'applicant', 'ad', 'city', 'area');
    }

    public function test_host_can_publish_room_and_users_can_browse(): void
    {
        ['host' => $host, 'ad' => $ad] = $this->seedRoomScenario();

        Sanctum::actingAs($host);

        $publishResponse = $this->postJson('/api/rooms', [
            'ad_id' => $ad->id,
            'room_type' => RoomType::PrivateRoom->value,
            'bed_count' => 1,
            'bathroom_shared' => false,
            'gender_preference' => GenderPreference::MaleOnly->value,
            'smoking_allowed' => false,
            'pets_allowed' => false,
            'utilities_included' => true,
            'monthly_rent' => 4000,
            'deposit_amount' => 4000,
            'min_stay_months' => 3,
        ]);

        $publishResponse->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.room_type', RoomType::PrivateRoom->value);

        $browseResponse = $this->getJson('/api/rooms?room_type=private_room&max_rent=5000');

        $browseResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data');
    }

    public function test_phase1_room_rental_charges_zero_platform_fee_by_default(): void
    {
        ['host' => $host, 'applicant' => $applicant, 'ad' => $ad] = $this->seedRoomScenario();

        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        Sanctum::actingAs($host);
        $roomId = (int) $this->postJson('/api/rooms', [
            'ad_id' => $ad->id,
            'room_type' => RoomType::PrivateRoom->value,
            'gender_preference' => GenderPreference::MaleOnly->value,
            'smoking_allowed' => false,
            'pets_allowed' => false,
            'monthly_rent' => 3000,
            'deposit_amount' => 3000,
            'min_stay_months' => 3,
        ])->json('data.id');

        Sanctum::actingAs($applicant);
        $applicationId = (int) $this->postJson("/api/rooms/{$roomId}/apply", [
            'move_in_date' => now()->addDays(4)->toDateString(),
            'stay_months' => 4,
            'occupation' => 'طالب جامعي',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
        ])->json('data.id');

        Sanctum::actingAs($host);
        $acceptResponse = $this->postJson("/api/dashboard/rooms/applications/{$applicationId}/accept");
        $acceptResponse->assertOk();

        $contractId = (int) $acceptResponse->json('data.contract.id');
        $contract = RentalContract::findOrFail($contractId);

        $this->assertEquals(0.00, (float) $contract->platform_fee_amount);
        $this->assertSame(
            0,
            ContractPayment::where('contract_id', $contract->id)
                ->where('payment_type', ContractPaymentType::Fee->value)
                ->count()
        );
    }

    public function test_platinum_applicant_receives_fee_discount_and_deposit_installments_on_acceptance(): void
    {
        ['host' => $host, 'applicant' => $applicant, 'ad' => $ad] = $this->seedRoomScenario();

        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        // Simulate Phase 2 activation of 5% room platform fee
        FeatureFlag::where('key', 'room_rental')->firstOrFail()->update([
            'config' => ['platform_fee_pct' => 5],
        ]);

        // Boost applicant to Platinum tier (>= 780)
        app(CreditScoreService::class)->recordEvent(
            $applicant->id,
            CreditScoreEventType::ManualAdjustment,
            delta: 200,
            reason: 'ترقية اختبارية للفئة البلاتينية'
        );

        Sanctum::actingAs($host);
        $roomId = (int) $this->postJson('/api/rooms', [
            'ad_id' => $ad->id,
            'room_type' => RoomType::PrivateRoom->value,
            'gender_preference' => GenderPreference::MaleOnly->value,
            'smoking_allowed' => false,
            'pets_allowed' => false,
            'monthly_rent' => 4000,
            'deposit_amount' => 4000,
            'min_stay_months' => 3,
        ])->json('data.id');

        Sanctum::actingAs($applicant);
        $applyResponse = $this->postJson("/api/rooms/{$roomId}/apply", [
            'move_in_date' => now()->addDays(5)->toDateString(),
            'stay_months' => 6,
            'occupation' => 'مهندس برمجيات',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
            'message' => 'أبحث عن سكن هادئ لمدة 6 أشهر',
        ]);

        $applyResponse->assertCreated()
            ->assertJsonPath('data.compatibility_score', 100)
            ->assertJsonPath('data.status', RoomApplicationStatus::Pending->value);

        $applicationId = (int) $applyResponse->json('data.id');

        Sanctum::actingAs($host);
        $acceptResponse = $this->postJson("/api/dashboard/rooms/applications/{$applicationId}/accept", [
            'host_notes' => 'مرحباً بك',
        ]);

        $acceptResponse->assertOk()
            ->assertJsonPath('data.application.status', RoomApplicationStatus::Contracted->value)
            ->assertJsonPath('data.contract.contract_type', ContractType::RoomShare->value)
            ->assertJsonPath('data.contract.status', ContractStatus::PendingSignatures->value);

        $contractId = (int) $acceptResponse->json('data.contract.id');
        $contract = RentalContract::findOrFail($contractId);

        // 5% of 4000 = 200; Platinum gets 30% discount => 140
        $this->assertEquals(140.00, (float) $contract->platform_fee_amount);

        // Deposit (4000) split into 2 installments for Platinum => 2 deposit rows + 1 rent + 1 platform_fee = 4 payments
        $depositPayments = ContractPayment::where('contract_id', $contract->id)
            ->where('payment_type', ContractPaymentType::Deposit->value)
            ->get();
        $this->assertCount(2, $depositPayments);
        $this->assertEquals(2000.00, (float) $depositPayments[0]->amount);

        // Tenant signs contract -> transitions to PendingPayment while fee & rent remain unpaid
        Sanctum::actingAs($applicant);
        $signResponse = $this->postJson("/api/contracts/{$contractId}/sign");
        $signResponse->assertOk()
            ->assertJsonPath('data.status', ContractStatus::PendingPayment->value);

        // Paying required fee and rent payments transitions contract to Active
        $requiredPayments = ContractPayment::where('contract_id', $contractId)
            ->whereIn('payment_type', [ContractPaymentType::Fee->value, ContractPaymentType::Rent->value])
            ->get();

        foreach ($requiredPayments as $requiredPayment) {
            $this->postJson("/api/contract-payments/{$requiredPayment->id}/mark-paid")
                ->assertOk()
                ->assertJsonPath('data.status', ContractPaymentStatus::Paid->value);
        }

        $this->assertDatabaseHas('rental_contracts', [
            'id' => $contractId,
            'status' => ContractStatus::Active->value,
        ]);
    }

    public function test_marking_contract_payment_paid_updates_status_and_credit_score(): void
    {
        ['host' => $host, 'applicant' => $applicant, 'ad' => $ad] = $this->seedRoomScenario();

        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        Sanctum::actingAs($host);
        $roomId = (int) $this->postJson('/api/rooms', [
            'ad_id' => $ad->id,
            'room_type' => RoomType::PrivateRoom->value,
            'monthly_rent' => 3000,
            'deposit_amount' => 3000,
        ])->json('data.id');

        Sanctum::actingAs($applicant);
        $applicationId = (int) $this->postJson("/api/rooms/{$roomId}/apply", [
            'move_in_date' => now()->addDays(2)->toDateString(),
            'stay_months' => 3,
        ])->json('data.id');

        Sanctum::actingAs($host);
        $contractId = (int) $this->postJson("/api/dashboard/rooms/applications/{$applicationId}/accept")
            ->json('data.contract.id');

        $rentPayment = ContractPayment::where('contract_id', $contractId)
            ->where('payment_type', ContractPaymentType::Rent->value)
            ->firstOrFail();

        $payResponse = $this->postJson("/api/contract-payments/{$rentPayment->id}/mark-paid");

        $payResponse->assertOk()
            ->assertJsonPath('data.status', ContractPaymentStatus::Paid->value);

        $this->assertDatabaseHas('user_credit_profiles', [
            'user_id' => $applicant->id,
            'score' => 615, // 600 default + 15 on-time payment
            'on_time_payments_count' => 1,
        ]);
    }
}
