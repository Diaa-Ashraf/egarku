<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint6;

use App\Enums\ContractType;
use App\Enums\DepositEscrowStatus;
use App\Enums\FeatureFlagStatus;
use App\Enums\GuaranteedRentStatus;
use App\Enums\LeaseTransferStatus;
use App\Enums\ManagedPropertyStatus;
use App\Models\FeatureFlag;
use App\Models\RentalContract;
use App\Models\User;
use App\Services\DepositEscrowService;
use App\Services\ManagedPropertyService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2FlaggedProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase2_routes_are_blocked_with_waitlist_when_not_live(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        $user = User::create([
            'name' => 'مستخدم مرحلة 2',
            'phone' => '01055550001',
            'email' => 'phase2@example.com',
            'password' => Hash::make('password123'),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/phase2/guaranteed-rent/enquiries')
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_key', 'guaranteed_rent')
            ->assertJsonPath('errors.feature_status', 'waitlist');

        $this->getJson('/api/phase2/lease-transfers')
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_status', 'waitlist');

        $this->postJson('/api/phase2/deposit-escrow', [])
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_status', 'waitlist');

        $this->getJson('/api/phase2/managed-properties')
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_status', 'waitlist');
    }

    public function test_phase2_products_work_end_to_end_when_feature_flags_flipped_live(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        foreach (['guaranteed_rent', 'lease_transfer', 'deposit_escrow', 'managed_furnished'] as $key) {
            FeatureFlag::where('key', $key)->firstOrFail()->update([
                'status' => FeatureFlagStatus::Live->value,
                'activated_at' => now(),
            ]);
        }

        $landlord = User::create([
            'name' => 'المالك طارق',
            'phone' => '01055550002',
            'email' => 'landlord-p2@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'المستأجر زياد',
            'phone' => '01055550003',
            'email' => 'tenant-p2@example.com',
            'password' => Hash::make('password123'),
        ]);

        // 1. Guaranteed Rent
        Sanctum::actingAs($landlord);
        $grResp = $this->postJson('/api/phase2/guaranteed-rent/enquiries', [
            'property_address' => 'المعادي شارع 9',
            'expected_market_rent' => 20000,
            'contract_months' => 12,
        ]);
        $grResp->assertCreated()
            ->assertJsonPath('data.status', GuaranteedRentStatus::Submitted->value);

        $enquiryId = (int) $grResp->json('data.id');
        $this->postJson("/api/phase2/guaranteed-rent/enquiries/{$enquiryId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', GuaranteedRentStatus::Active->value)
            ->assertJsonPath('data.contract.contract_type', ContractType::GuaranteedRent->value);

        // 2. Lease Transfer
        $ltResp = $this->postJson('/api/phase2/lease-transfers', [
            'title' => 'نقل عقد مكتب في المهندسين 6 شهور',
            'monthly_rent' => 12000,
            'remaining_months' => 6,
            'deposit_to_transfer' => 12000,
        ]);
        $ltResp->assertCreated()
            ->assertJsonPath('data.status', LeaseTransferStatus::Listed->value);

        $listingId = (int) $ltResp->json('data.id');

        Sanctum::actingAs($tenant);
        $this->postJson("/api/phase2/lease-transfers/{$listingId}/request")
            ->assertOk()
            ->assertJsonPath('data.status', LeaseTransferStatus::PendingLandlordApproval->value);

        Sanctum::actingAs($landlord);
        $completeResp = $this->postJson("/api/phase2/lease-transfers/{$listingId}/complete");
        $completeResp->assertOk()
            ->assertJsonPath('data.status', LeaseTransferStatus::Completed->value)
            ->assertJsonPath('data.new_contract.contract_type', ContractType::LeaseTransfer->value);

        $contractId = (int) $completeResp->json('data.new_contract.id');

        // 3. Deposit Escrow
        $escrowResp = $this->postJson('/api/phase2/deposit-escrow', [
            'contract_id' => $contractId,
            'deposit_amount' => 12000,
        ]);
        $escrowResp->assertCreated()
            ->assertJsonPath('data.status', DepositEscrowStatus::PendingFunding->value);

        $escrowId = (int) $escrowResp->json('data.id');

        Sanctum::actingAs($tenant);
        $this->postJson("/api/phase2/deposit-escrow/{$escrowId}/fund")
            ->assertOk()
            ->assertJsonPath('data.status', DepositEscrowStatus::Held->value);

        $this->postJson("/api/phase2/deposit-escrow/{$escrowId}/inspection", [
            'phase' => 'checkout',
            'photos' => ['https://example.com/checkout-1.jpg'],
        ])->assertOk();

        $resolved = app(DepositEscrowService::class)->resolveEscrow($escrowId, 2000.0, 'خصم تلفيات دهان');
        $this->assertEquals(DepositEscrowStatus::PartiallyReleased, $resolved->status);
        $this->assertEquals(10000.00, (float) $resolved->released_to_tenant_amount);

        // 4. Managed Furnished Property
        Sanctum::actingAs($landlord);
        $mpResp = $this->postJson('/api/phase2/managed-properties', [
            'property_title' => 'شقة مفروشة فاخرة بالزمالك',
            'nightly_rate' => 2500,
            'monthly_target_revenue' => 50000,
            'commission_pct' => 20,
        ]);
        $mpResp->assertCreated()
            ->assertJsonPath('data.status', ManagedPropertyStatus::Onboarding->value);

        $mpId = (int) $mpResp->json('data.id');
        $updatedMp = app(ManagedPropertyService::class)->recordMonthlyPerformance($mpId, 40000, 3000);
        // 40000 - 3000 expenses - 8000 (20% commission) = 29000 net payout
        $this->assertEquals(29000.00, (float) $updatedMp->owner_net_payout_to_date);
        $this->assertEquals(ManagedPropertyStatus::Active, $updatedMp->status);
        $this->assertNotNull(RentalContract::find($contractId));
    }
}
