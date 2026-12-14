<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint5;

use App\Enums\AvailabilityStatus;
use App\Enums\ContractType;
use App\Enums\CorporateAccountStatus;
use App\Enums\CorporateBillingCycle;
use App\Enums\CorporateInvoiceStatus;
use App\Enums\CorporateRequestStatus;
use App\Enums\FeatureFlagStatus;
use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\CorporateInvoice;
use App\Models\FeatureFlag;
use App\Models\Marketplace;
use App\Models\User;
use App\Services\B2bHousingService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class B2bHousingTest extends TestCase
{
    use RefreshDatabase;

    private function seedB2bScenario(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $b2bFlag = FeatureFlag::where('key', 'b2b_housing')->firstOrFail();
        $this->assertSame(FeatureFlagStatus::Waitlist, $b2bFlag->status);

        // Enable B2B housing inside test to verify Phase 2 B2B flow end-to-end
        $b2bFlag->update([
            'status' => FeatureFlagStatus::Live->value,
            'activated_at' => now(),
        ]);

        $hrUser = User::create([
            'name' => 'مدير الموارد البشرية',
            'phone' => '01033330001',
            'email' => 'hr-b2b@example.com',
            'password' => Hash::make('password123'),
        ]);

        $landlord = User::create([
            'name' => 'مالك الوحدات',
            'phone' => '01033330002',
            'email' => 'landlord-b2b@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'التجمع الخامس']);
        $marketplace = Marketplace::create(['name' => 'سكن', 'slug' => 'housing-s5']);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق مفروشة',
            'slug' => 'furnished-s5',
        ]);

        $adWeekly = Ad::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مفروشة أسبوعية لفرق المشاريع',
            'share_slug' => 'weekly-corp-apt-s5',
            'description' => 'مجهزة بالكامل',
            'price' => 5000,
            'price_unit' => 'weekly',
            'status' => 'active',
        ]);

        $adMonthly = Ad::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مفروشة شهرية للموظفين',
            'share_slug' => 'monthly-corp-apt-s5',
            'description' => 'إقامة 6 أشهر',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);

        return compact('hrUser', 'landlord', 'city', 'area', 'adWeekly', 'adMonthly');
    }

    public function test_company_registration_verification_and_housing_request_flow(): void
    {
        ['hrUser' => $hrUser, 'city' => $city, 'area' => $area] = $this->seedB2bScenario();

        Sanctum::actingAs($hrUser);

        $registerResp = $this->postJson('/api/b2b/accounts', [
            'company_name' => 'شركة النيل للتقنية',
            'commercial_register' => 'CR-998877',
            'contact_person' => 'أحمد سامي',
            'contact_phone' => '01033330001',
            'contact_email' => 'hr@niletech.eg',
            'payment_terms_days' => 15,
        ]);

        $registerResp->assertCreated()
            ->assertJsonPath('data.status', CorporateAccountStatus::PendingVerification->value);

        $accountId = (int) $registerResp->json('data.id');

        // Unverified company cannot submit housing requests yet
        $this->postJson('/api/b2b/requests', [
            'corporate_account_id' => $accountId,
            'title' => 'سكن فريق مشروع التجمع',
            'units_needed' => 2,
            'billing_cycle' => CorporateBillingCycle::Weekly->value,
            'duration_weeks' => 8,
            'move_in_date' => now()->addDays(3)->toDateString(),
        ])->assertStatus(422);

        // Verify company
        app(B2bHousingService::class)->verifyCompany($accountId, creditLimit: 200000);

        $requestResp = $this->postJson('/api/b2b/requests', [
            'corporate_account_id' => $accountId,
            'title' => 'سكن فريق مشروع التجمع',
            'city_id' => $city->id,
            'area_id' => $area->id,
            'units_needed' => 2,
            'occupants_count' => 4,
            'billing_cycle' => CorporateBillingCycle::Weekly->value,
            'duration_weeks' => 8,
            'move_in_date' => now()->addDays(3)->toDateString(),
            'budget_per_unit' => 6000,
        ]);

        $requestResp->assertCreated()
            ->assertJsonPath('data.status', CorporateRequestStatus::Submitted->value);
    }

    public function test_unit_allocation_consolidated_monthly_invoice_and_payment(): void
    {
        ['hrUser' => $hrUser, 'adWeekly' => $adWeekly, 'adMonthly' => $adMonthly] = $this->seedB2bScenario();
        $service = app(B2bHousingService::class);

        $account = $service->registerCompany($hrUser->id, [
            'company_name' => 'شركة الدلتا الهندسية',
            'contact_person' => 'سارة علي',
            'contact_phone' => '01044440001',
            'contact_email' => 'billing@delta.eg',
            'payment_terms_days' => 15,
        ]);
        $service->verifyCompany($account->id);

        $housingRequest = $service->createHousingRequest($hrUser->id, [
            'corporate_account_id' => $account->id,
            'title' => 'سكن مهندسي الموقع',
            'units_needed' => 2,
            'billing_cycle' => CorporateBillingCycle::Monthly->value,
            'duration_months' => 6,
            'move_in_date' => now()->startOfMonth()->toDateString(),
        ]);

        $alloc1 = $service->allocateUnit($housingRequest->id, $adWeekly->id, [
            'billing_cycle' => CorporateBillingCycle::Weekly->value,
            'rate_amount' => 5000,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'occupant_name' => 'م. طارق',
        ]);

        $alloc2 = $service->allocateUnit($housingRequest->id, $adMonthly->id, [
            'billing_cycle' => CorporateBillingCycle::Monthly->value,
            'rate_amount' => 18000,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'occupant_name' => 'م. خالد',
        ]);

        $this->assertEquals(ContractType::B2bCorporate, $alloc1->contract->contract_type);
        $this->assertEquals(AvailabilityStatus::Rented, $adWeekly->fresh()->availability_status);

        // Run monthly consolidated invoice command
        $this->artisan('b2b:generate-invoices')->assertExitCode(0);
        // Running again in same month is idempotent
        $this->artisan('b2b:generate-invoices')->assertExitCode(0);

        $invoices = CorporateInvoice::where('corporate_account_id', $account->id)->with('items')->get();
        $this->assertCount(1, $invoices);

        $invoice = $invoices->first();
        // Weekly (5000 * 4 = 20000) + Monthly (18000 * 1 = 18000) = 38000
        $this->assertEquals(38000.00, (float) $invoice->total_amount);
        $this->assertCount(2, $invoice->items);

        Sanctum::actingAs($hrUser);
        $this->getJson("/api/b2b/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.invoice_number', $invoice->invoice_number);

        $service->markInvoicePaid($invoice->id);
        $this->assertEquals(CorporateInvoiceStatus::Paid, $invoice->fresh()->status);
    }
}
