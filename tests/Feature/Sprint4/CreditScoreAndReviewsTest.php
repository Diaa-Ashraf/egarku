<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint4;

use App\Enums\AdReportReason;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\ReviewDirection;
use App\Models\Ad;
use App\Models\AdReport;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\RentalContract;
use App\Models\Review;
use App\Models\User;
use App\Services\AdReportService;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreditScoreAndReviewsTest extends TestCase
{
    use RefreshDatabase;

    private function seedContractParties(): array
    {
        $this->seed(FeatureFlagSeeder::class);

        $landlord = User::create([
            'name' => 'المالك كريم',
            'phone' => '01022220001',
            'email' => 'landlord-s4@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'المستأجر عمر',
            'phone' => '01022220002',
            'email' => 'tenant-s4@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الجيزة', 'slug' => 'giza-s4']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الدقي', 'slug' => 'dokki-s4']);
        $marketplace = Marketplace::create(['name' => 'سكن', 'slug' => 'housing-rev-s4']);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments-s4',
        ]);

        $ad = Ad::create([
            'user_id' => $landlord->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة في الدقي',
            'slug' => 'apt-dokki-s4',
            'description' => 'شقة ممتازة',
            'price' => 10000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);

        $contract = RentalContract::create([
            'contract_type' => ContractType::Standard->value,
            'ad_id' => $ad->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'billing_cycle' => 'monthly',
            'rent_amount' => 10000,
            'deposit_amount' => 10000,
            'platform_fee_amount' => 0,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'status' => ContractStatus::Completed->value,
            'landlord_signed_at' => now()->subMonth(),
            'tenant_signed_at' => now()->subMonth(),
        ]);

        return compact('landlord', 'tenant', 'ad', 'contract');
    }

    public function test_two_sided_blind_window_review_publishes_both_and_updates_credit_score(): void
    {
        ['landlord' => $landlord, 'tenant' => $tenant, 'contract' => $contract] = $this->seedContractParties();

        // Tenant submits first -> held in blind window (published_at is null)
        Sanctum::actingAs($tenant);
        $tenantReviewResp = $this->postJson("/api/contracts/{$contract->id}/reviews", [
            'rating' => 5,
            'comment' => 'مالك محترم جداً والشقة مطابقة للوصف',
            'criteria_scores' => ['cleanliness' => 5, 'communication' => 5],
        ]);

        $tenantReviewResp->assertCreated()
            ->assertJsonPath('data.review_direction', ReviewDirection::TenantToLandlord->value)
            ->assertJsonPath('data.published_at', null);

        // Landlord checks contract reviews before submitting -> cannot see tenant's unpublished review
        Sanctum::actingAs($landlord);
        $this->getJson("/api/contracts/{$contract->id}/reviews")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Landlord submits counter review -> BOTH reviews publish immediately
        $landlordReviewResp = $this->postJson("/api/contracts/{$contract->id}/reviews", [
            'rating' => 5,
            'comment' => 'مستأجر ملتزم جداً بالمواعيد',
        ]);

        $landlordReviewResp->assertCreated();
        $this->assertNotNull($landlordReviewResp->json('data.published_at'));

        // Both users received +10 PositiveReview bonus
        $this->assertDatabaseHas('user_credit_profiles', [
            'user_id' => $landlord->id,
            'score' => 610,
            'reviews_count' => 1,
        ]);

        $this->assertDatabaseHas('user_credit_profiles', [
            'user_id' => $tenant->id,
            'score' => 610,
            'reviews_count' => 1,
        ]);

        // Public trust profile endpoint
        $this->getJson("/api/tenants/{$tenant->id}/trust-profile")
            ->assertOk()
            ->assertJsonPath('data.credit_profile.score', 610)
            ->assertJsonPath('data.credit_profile.tier', 'silver');
    }

    public function test_14_day_blind_window_command_publishes_aged_single_sided_review(): void
    {
        ['landlord' => $landlord, 'tenant' => $tenant, 'ad' => $ad, 'contract' => $contract] = $this->seedContractParties();

        $review = Review::create([
            'reviewer_id' => $tenant->id,
            'reviewee_id' => $landlord->id,
            'ad_id' => $ad->id,
            'contract_id' => $contract->id,
            'review_direction' => ReviewDirection::TenantToLandlord->value,
            'rating' => 4,
            'comment' => 'تجربة جيدة',
            'is_verified_deal' => true,
            'published_at' => null,
            'is_approved' => true,
        ]);

        Review::where('id', $review->id)->update(['created_at' => now()->subDays(15)]);

        $this->artisan('contracts:request-reviews')->assertExitCode(0);

        $this->assertNotNull($review->fresh()->published_at);
        $this->assertDatabaseHas('user_credit_profiles', [
            'user_id' => $landlord->id,
            'score' => 610,
        ]);
    }

    public function test_confirmed_fake_ad_violation_penalizes_advertiser_credit_score(): void
    {
        ['landlord' => $landlord, 'tenant' => $tenant, 'ad' => $ad] = $this->seedContractParties();

        $report = AdReport::create([
            'ad_id' => $ad->id,
            'reporter_id' => $tenant->id,
            'reason' => AdReportReason::FakeListing->value,
            'details' => 'الإعلان وهمي',
            'status' => 'pending',
        ]);

        app(AdReportService::class)->confirmViolation($report, 'تم التأكد من مخالفة الإعلان');

        $this->assertDatabaseHas('user_credit_profiles', [
            'user_id' => $landlord->id,
            'score' => 540, // 600 - 60 FakeAdViolation
            'disputes_count' => 1,
        ]);
    }
}
