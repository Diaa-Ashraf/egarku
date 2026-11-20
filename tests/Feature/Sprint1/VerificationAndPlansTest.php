<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint1;

use App\Enums\AdvertiserRole;
use App\Enums\PlanTargetAudience;
use App\Enums\VerificationLevel;
use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Database\Seeders\BusinessPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VerificationAndPlansTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{user: User, vendor: VendorProfile, ad: Ad, admin: AdminUser}
     */
    private function seedAdvertiserContext(): array
    {
        $admin = AdminUser::create([
            'name' => 'المراجع الإداري',
            'email' => 'reviewer@ejarku.com',
            'password' => Hash::make('password123'),
        ]);

        $user = User::create([
            'name' => 'خالد عبدالله',
            'phone' => '01022223333',
            'email' => 'owner@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);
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

        $vendor = VendorProfile::create([
            'user_id' => $user->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'individual',
            'advertiser_role' => AdvertiserRole::Owner->value,
            'display_name' => 'خالد المالك',
            'work_phone' => '01022223333',
            'verification_status' => 'pending',
        ]);

        $ad = Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة بالمعادي من المالك مباشرة',
            'description' => 'شقة تشطيب ممتاز بدون عمولة سماسرة',
            'price' => 16000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);

        return compact('user', 'vendor', 'ad', 'admin');
    }

    public function test_business_plans_endpoint_returns_seeded_plans_and_filters_by_target_audience(): void
    {
        $this->seed(BusinessPlanSeeder::class);

        $allResponse = $this->getJson('/api/plans');
        $allResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(4, 'data');

        $firstPlan = $allResponse->json('data.0');
        $this->assertSame('owner_direct', $firstPlan['slug']);
        $this->assertTrue($firstPlan['includes_verified_badge']);
        $this->assertTrue($firstPlan['includes_owner_badge']);
        $this->assertTrue($firstPlan['has_single_player_pro']);
        $this->assertSame(10, $firstPlan['matching_leads_limit']);
        $this->assertIsArray($firstPlan['features_json']);
        $this->assertNotEmpty($firstPlan['features_json']);

        Plan::create([
            'slug' => 'universal_starter',
            'name' => 'الباقة الشاملة',
            'target_audience' => PlanTargetAudience::All->value,
            'price' => 99,
            'duration_days' => 30,
            'ad_limit' => 3,
            'featured_limit' => 0,
            'is_active' => true,
            'sort_order' => 99,
        ]);

        $ownerFiltered = $this->getJson('/api/plans?target_audience=owner');
        $ownerFiltered->assertOk()
            ->assertJsonCount(2, 'data');

        $slugs = collect($ownerFiltered->json('data'))->pluck('slug')->all();
        $this->assertSame(['owner_direct', 'universal_starter'], $slugs);
    }

    public function test_verification_request_submission_validation_deduplication_and_listing(): void
    {
        Storage::fake('public');
        $ctx = $this->seedAdvertiserContext();
        Sanctum::actingAs($ctx['user']);

        $invalid = $this->postJson('/api/vendor/verification-requests', [
            'verification_type' => 'invalid_type',
        ]);

        $invalid->assertStatus(422)
            ->assertJsonValidationErrors(['verification_type', 'documents']);

        $errors = $invalid->json('errors');
        $this->assertSame('نوع التوثيق المختار غير صالح', $errors['verification_type'][0]);
        $this->assertSame('يجب إرفاق مستند واحد على الأقل للتوثيق', $errors['documents'][0]);

        $submit = $this->post('/api/vendor/verification-requests', [
            'verification_type' => VerificationType::OwnershipProof->value,
            'ad_id' => $ctx['ad']->id,
            'documents' => [
                UploadedFile::fake()->image('deed.jpg'),
                UploadedFile::fake()->create('utility-bill.pdf', 120, 'application/pdf'),
            ],
            'notes' => 'مرفق عقد الملكية وإيصال الكهرباء',
        ], ['Accept' => 'application/json']);

        $submit->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم إرسال طلب التوثيق بنجاح وجارٍ مراجعته')
            ->assertJsonPath('data.verification_type', VerificationType::OwnershipProof->value)
            ->assertJsonPath('data.status', VerificationStatus::Pending->value);

        $createdRequest = VerificationRequest::firstOrFail();
        $this->assertCount(2, $createdRequest->documents);
        foreach ($createdRequest->documents as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Duplicate pending request of same type and ad is blocked
        $duplicate = $this->post('/api/vendor/verification-requests', [
            'verification_type' => VerificationType::OwnershipProof->value,
            'ad_id' => $ctx['ad']->id,
            'documents' => [UploadedFile::fake()->image('deed-2.jpg')],
        ], ['Accept' => 'application/json']);

        $duplicate->assertStatus(422)
            ->assertJsonPath('message', 'لديك طلب توثيق قيد المراجعة بالفعل لهذا النوع');

        $list = $this->getJson('/api/vendor/verification-requests');
        $list->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $createdRequest->id);
    }

    public function test_approving_ownership_proof_activates_direct_owner_badge_and_switching_to_broker_revokes_it(): void
    {
        Storage::fake('public');
        $ctx = $this->seedAdvertiserContext();
        Sanctum::actingAs($ctx['user']);

        $service = app(VerificationService::class);
        $request = $service->submit([
            'verification_type' => VerificationType::OwnershipProof->value,
            'ad_id' => $ctx['ad']->id,
            'documents' => [UploadedFile::fake()->image('ownership.jpg')],
        ], $ctx['user']->id);

        $approved = $service->approve($request, $ctx['admin']->id);

        $this->assertSame(VerificationStatus::Approved, $approved->status);
        $this->assertSame($ctx['admin']->id, $approved->reviewed_by);

        $vendor = $ctx['vendor']->fresh();
        $this->assertTrue($vendor->is_verified);
        $this->assertTrue($vendor->is_direct_owner_verified);
        $this->assertNotNull($vendor->owner_verified_at);
        $this->assertSame(VerificationLevel::OwnerDirect, $vendor->verification_level);
        $this->assertSame(AdvertiserRole::Owner, $vendor->advertiser_role);

        $this->assertTrue($ctx['ad']->fresh()->ownership_verified);

        $notification = UserNotification::where('user_id', $ctx['user']->id)
            ->where('type', UserNotification::TYPE_VERIFICATION_UPDATE)
            ->first();
        $this->assertNotNull($notification);

        // Exposed cleanly in public vendor & ad APIs
        $this->getJson("/api/vendors/{$vendor->id}")
            ->assertOk()
            ->assertJsonPath('data.vendor.is_direct_owner_verified', true)
            ->assertJsonPath('data.vendor.verification_level', VerificationLevel::OwnerDirect->value)
            ->assertJsonPath('data.ads.data.0.ownership_verified', true);

        $this->getJson("/api/ads/{$ctx['ad']->id}")
            ->assertOk()
            ->assertJsonPath('data.ad.ownership_verified', true)
            ->assertJsonPath('data.ad.vendor_profile.is_direct_owner_verified', true);

        // Switching advertiser_role to broker revokes direct-owner badge
        $this->putJson('/api/vendor/profile', [
            'advertiser_role' => AdvertiserRole::Broker->value,
        ])->assertOk()
            ->assertJsonPath('data.advertiser_role', AdvertiserRole::Broker->value)
            ->assertJsonPath('data.is_direct_owner_verified', false);

        $updatedVendor = $vendor->fresh();
        $this->assertFalse($updatedVendor->is_direct_owner_verified);
        $this->assertNull($updatedVendor->owner_verified_at);
        $this->assertSame(VerificationLevel::Identity, $updatedVendor->verification_level);
    }

    public function test_rejecting_verification_request_records_reason_and_notifies_user(): void
    {
        Storage::fake('public');
        $ctx = $this->seedAdvertiserContext();
        $service = app(VerificationService::class);

        $request = $service->submit([
            'verification_type' => VerificationType::IdentityKyc->value,
            'documents' => [UploadedFile::fake()->image('id-card.jpg')],
        ], $ctx['user']->id);

        $rejected = $service->reject($request, 'صورة البطاقة غير واضحة يرجى إعادة الرفع', $ctx['admin']->id);

        $this->assertSame(VerificationStatus::Rejected, $rejected->status);
        $this->assertSame('صورة البطاقة غير واضحة يرجى إعادة الرفع', $rejected->rejection_reason);

        $vendor = $ctx['vendor']->fresh();
        $this->assertFalse($vendor->is_verified);
        $this->assertFalse($vendor->is_direct_owner_verified);

        $notification = UserNotification::where('user_id', $ctx['user']->id)
            ->where('type', UserNotification::TYPE_VERIFICATION_UPDATE)
            ->latest('id')
            ->first();
        $this->assertNotNull($notification);
        $this->assertSame('تم رفض طلب التوثيق', $notification->title);
        $this->assertSame('صورة البطاقة غير واضحة يرجى إعادة الرفع', $notification->body);
    }
}
