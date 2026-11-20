<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint1;

use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\AdReport;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Services\AdReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdReportModerationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, vendor: VendorProfile, ad: Ad, admin: AdminUser, reporters: array<int, User>}
     */
    private function seedReportContext(): array
    {
        $admin = AdminUser::create([
            'name' => 'مشرف البلاغات',
            'email' => 'moderator@ejarku.com',
            'password' => Hash::make('password123'),
        ]);

        $owner = User::create([
            'name' => 'صاحب الإعلان',
            'phone' => '01055550001',
            'email' => 'adowner@example.com',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'الجيزة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الشيخ زايد']);
        $marketplace = Marketplace::create([
            'name' => 'العقارات',
            'slug' => 'real-estate',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
            'sort_order' => 1,
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $owner->id,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'individual',
            'advertiser_role' => AdvertiserRole::Owner->value,
            'display_name' => 'معلن مباشر',
            'is_verified' => true,
            'is_direct_owner_verified' => true,
            'owner_verified_at' => now(),
            'verification_status' => 'approved',
            'verification_level' => VerificationLevel::OwnerDirect->value,
        ]);

        $ad = Ad::create([
            'user_id' => $owner->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مميزة بالشيخ زايد',
            'description' => 'شقة تشطيب فاخر متاحة للإيجار الشهري',
            'price' => 19000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'ownership_verified' => true,
        ]);

        $reporters = [];
        for ($i = 1; $i <= 3; $i++) {
            $reporters[] = User::create([
                'name' => "مبلغ رقم {$i}",
                'phone' => "0106666000{$i}",
                'email' => "reporter{$i}@example.com",
                'password' => Hash::make('password123'),
            ]);
        }

        return compact('owner', 'vendor', 'ad', 'admin', 'reporters');
    }

    public function test_report_endpoint_validates_arabic_messages_prevents_self_report_and_blocks_duplicates(): void
    {
        $ctx = $this->seedReportContext();

        // Validation failure
        Sanctum::actingAs($ctx['reporters'][0]);
        $invalid = $this->postJson("/api/ads/{$ctx['ad']->id}/report", [
            'reason' => 'unknown_reason',
            'details' => 'قصير',
        ]);

        $invalid->assertStatus(422)
            ->assertJsonValidationErrors(['reason', 'details']);

        $errors = $invalid->json('errors');
        $this->assertSame('سبب البلاغ المختار غير صالح', $errors['reason'][0]);
        $this->assertSame('يرجى كتابة تفاصيل أوضح للبلاغ (10 أحرف على الأقل)', $errors['details'][0]);

        // Self-report blocked
        Sanctum::actingAs($ctx['owner']);
        $this->postJson("/api/ads/{$ctx['ad']->id}/report", [
            'reason' => AdReportReason::FakeListing->value,
            'details' => 'محاولة إبلاغ عن نفسي لا يجب أن تنجح',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'لا يمكنك الإبلاغ عن إعلانك الخاص');

        // Valid report + duplicate blocked
        Storage::fake('public');
        Sanctum::actingAs($ctx['reporters'][0]);
        $first = $this->post("/api/ads/{$ctx['ad']->id}/report", [
            'reason' => AdReportReason::WrongPrice->value,
            'details' => 'السعر الفعلي مختلف تماماً عن السعر المذكور في الإعلان',
            'evidence_images' => [UploadedFile::fake()->image('chat-proof.jpg')],
        ], ['Accept' => 'application/json']);

        $first->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم استلام بلاغك بنجاح وسيتم فحصه من فريق المراجعة');

        $report = AdReport::firstOrFail();
        $this->assertCount(1, $report->evidence_images);
        Storage::disk('public')->assertExists($report->evidence_images[0]);

        $this->postJson("/api/ads/{$ctx['ad']->id}/report", [
            'reason' => AdReportReason::FakeListing->value,
            'details' => 'إبلاغ مكرر من نفس المستخدم قبل البت في الأول',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'لقد قمت بالإبلاغ عن هذا الإعلان مسبقاً وهو قيد المراجعة');
    }

    public function test_auto_flags_and_pauses_ad_when_reaching_unique_report_threshold(): void
    {
        $ctx = $this->seedReportContext();
        Setting::set('ad_report_auto_flag_threshold', 3);
        Setting::set('ad_report_auto_pause_enabled', true);

        foreach ([0, 1] as $index) {
            Sanctum::actingAs($ctx['reporters'][$index]);
            $this->postJson("/api/ads/{$ctx['ad']->id}/report", [
                'reason' => AdReportReason::AlreadyRented->value,
                'details' => 'تم التواصل وأفاد أن الشقة مؤجرة منذ أسبوعين',
            ])->assertStatus(201);
        }

        $adAfterTwo = $ctx['ad']->fresh();
        $this->assertFalse($adAfterTwo->is_flagged);
        $this->assertSame('active', $adAfterTwo->status);

        Sanctum::actingAs($ctx['reporters'][2]);
        $this->postJson("/api/ads/{$ctx['ad']->id}/report", [
            'reason' => AdReportReason::FakeListing->value,
            'details' => 'الإعلان غير حقيقي ويستخدم صوراً لوحدة أخرى',
        ])->assertStatus(201);

        $adAfterThree = $ctx['ad']->fresh();
        $this->assertTrue($adAfterThree->is_flagged);
        $this->assertSame('pending', $adAfterThree->status);
    }

    public function test_confirming_broker_posing_as_owner_violation_revokes_badges_rejects_ad_and_notifies_both_parties(): void
    {
        $ctx = $this->seedReportContext();
        $service = app(AdReportService::class);

        $report = $service->submitReport($ctx['ad']->id, [
            'reason' => AdReportReason::BrokerPosingAsOwner->value,
            'details' => 'المعلن يطلب عمولة سمسرة عند التواصل رغم وجود شارة مالك مباشر',
        ], $ctx['reporters'][0]->id);

        $confirmed = $service->confirmViolation(
            $report,
            'ثبت من المحادثات أنه وسيط عقاري وليس مالك الوحدة',
            $ctx['admin']->id,
            true
        );

        $this->assertSame(AdReportStatus::ConfirmedViolation, $confirmed->status);
        $this->assertSame($ctx['admin']->id, $confirmed->reviewed_by);

        $ad = $ctx['ad']->fresh();
        $this->assertSame('rejected', $ad->status);
        $this->assertTrue($ad->is_flagged);
        $this->assertFalse($ad->ownership_verified);

        $vendor = $ctx['vendor']->fresh();
        $this->assertFalse($vendor->is_direct_owner_verified);
        $this->assertNull($vendor->owner_verified_at);
        $this->assertSame(AdvertiserRole::Broker, $vendor->advertiser_role);
        $this->assertSame(VerificationLevel::Identity, $vendor->verification_level);

        $ownerNotif = UserNotification::where('user_id', $ctx['owner']->id)
            ->where('type', UserNotification::TYPE_REPORT_UPDATE)
            ->first();
        $reporterNotif = UserNotification::where('user_id', $ctx['reporters'][0]->id)
            ->where('type', UserNotification::TYPE_REPORT_UPDATE)
            ->first();

        $this->assertNotNull($ownerNotif);
        $this->assertNotNull($reporterNotif);
    }

    public function test_dismissing_last_open_report_clears_ad_flagged_state(): void
    {
        $ctx = $this->seedReportContext();
        Setting::set('ad_report_auto_flag_threshold', 1);
        Setting::set('ad_report_auto_pause_enabled', false);

        $service = app(AdReportService::class);
        $report = $service->submitReport($ctx['ad']->id, [
            'reason' => AdReportReason::Unreachable->value,
            'details' => 'حاولت الاتصال مرتين ولم يتم الرد',
        ], $ctx['reporters'][0]->id);

        $this->assertTrue($ctx['ad']->fresh()->is_flagged);

        $dismissed = $service->dismiss($report, 'تم التواصل مع المعلن والتأكد من صحة الرقم', $ctx['admin']->id);

        $this->assertSame(AdReportStatus::Dismissed, $dismissed->status);
        $this->assertFalse($ctx['ad']->fresh()->is_flagged);
    }
}
