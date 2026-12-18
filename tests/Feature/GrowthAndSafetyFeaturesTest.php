<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Enums\PropertyType;
use App\Filament\Resources\AdReports\Pages\ListAdReports;
use App\Filament\Resources\Ads\Pages\ImportAds;
use App\Models\Ad;
use App\Models\AdImportBatch;
use App\Models\AdminUser;
use App\Models\AdReport;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\Setting;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\AdReportService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class GrowthAndSafetyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function seedRealEstateFixtures(): array
    {
        $vendorUser = User::factory()->create(['phone' => '01012345678']);
        $reporterUser = User::factory()->create(['phone' => '01099998888']);
        $otherUser = User::factory()->create(['phone' => '01077776666']);

        $alexCity = City::create(['name' => 'الأسكندرية', 'country' => 'EG']);
        $smouhaArea = Area::create(['city_id' => $alexCity->id, 'name' => 'سموحة']);
        $cairoCity = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $maadiArea = Area::create(['city_id' => $cairoCity->id, 'name' => 'المعادي']);

        $marketplace = Marketplace::create([
            'name' => 'عقارات سكنية وتجارية',
            'slug' => 'real-estate',
            'is_active' => true,
        ]);

        $apartmentsCat = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق سكنية',
            'slug' => 'apartments',
        ]);

        $roomsCat = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'سكن غرف',
            'slug' => 'rooms',
        ]);

        $vendorProfile = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب سموحة العقاري',
            'advertiser_role' => 'owner',
            'work_phone' => '01012345678',
            'whatsapp' => '01012345678',
        ]);

        return [
            'vendorUser' => $vendorUser,
            'reporterUser' => $reporterUser,
            'otherUser' => $otherUser,
            'alexCity' => $alexCity,
            'smouhaArea' => $smouhaArea,
            'cairoCity' => $cairoCity,
            'maadiArea' => $maadiArea,
            'marketplace' => $marketplace,
            'apartmentsCat' => $apartmentsCat,
            'roomsCat' => $roomsCat,
            'vendorProfile' => $vendorProfile,
        ];
    }

    public function test_module1_ai_ad_draft_generator_extracts_fields_market_benchmark_and_checklist(): void
    {
        $fx = $this->seedRealEstateFixtures();

        // Seed 2 active ads in Smouha (avg 15,000 EGP/month)
        foreach ([14000, 16000] as $idx => $price) {
            Ad::create([
                'user_id' => $fx['vendorUser']->id,
                'vendor_profile_id' => $fx['vendorProfile']->id,
                'marketplace_id' => $fx['marketplace']->id,
                'category_id' => $fx['apartmentsCat']->id,
                'area_id' => $fx['smouhaArea']->id,
                'title' => "شقة نشطة في سموحة {$idx}",
                'description' => 'وصف تفصيلي لشقة سكنية في سموحة قريبة من جميع الخدمات.',
                'price' => $price,
                'price_unit' => 'monthly',
                'property_type' => PropertyType::Apartment->value,
                'status' => 'active',
            ]);
        }

        // Validation error on too-short prompt returns Arabic message
        Sanctum::actingAs($fx['vendorUser']);
        $this->postJson('/api/ads/ai-draft', ['prompt' => 'شقة'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['prompt']);

        // Gemini live structured JSON response
        Setting::set('ai_enabled', '1', 'ai');
        Setting::set('ai_provider', 'gemini', 'ai');
        Setting::set('gemini_api_key', 'test-gemini-key', 'ai');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'شقة 3 غرف مفروشة بالكامل في قلب سموحة',
                                'description' => "شقة مميزة 3 غرف نوم مفروشة بالكامل في سموحة بسعر 12,000 ج.م شهرياً.\nالمساحة 140 متر وتناسب العائلات مع قربها من الخدمات والنادي.",
                                'tags' => ['شقة', 'سموحة', 'الأسكندرية', 'مفروش'],
                            ], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->postJson('/api/ads/ai-draft', [
            'prompt' => 'شقة 3 غرف في سموحة 140 متر، 12 ألف في الشهر، مفروشة',
            'tone' => 'practical',
        ])->assertOk();

        $res->assertJsonPath('data.used_ai', true)
            ->assertJsonPath('data.draft.area_id', (string) $fx['smouhaArea']->id)
            ->assertJsonPath('data.draft.city_id', (string) $fx['alexCity']->id)
            ->assertJsonPath('data.draft.category_id', (string) $fx['apartmentsCat']->id)
            ->assertJsonPath('data.draft.price', '12000')
            ->assertJsonPath('data.draft.bedrooms_count', '3')
            ->assertJsonPath('data.draft.area_sqm', '140')
            ->assertJsonPath('data.draft.is_furnished', true)
            ->assertJsonPath('data.price_breakdown.monthly', 12000)
            ->assertJsonPath('data.price_breakdown.yearly', 144000)
            ->assertJsonPath('data.market_comparison.avg_monthly_price', 15000)
            ->assertJsonPath('data.market_comparison.verdict', 'below_market');

        $this->assertContains('سموحة', $res->json('data.tags'));
        $this->assertNotEmpty($res->json('data.missing_checklist'));
    }

    public function test_module2_bulk_import_template_preview_fix_commit_and_admin_import(): void
    {
        $this->seed(RoleSeeder::class);
        $fx = $this->seedRealEstateFixtures();

        Sanctum::actingAs($fx['vendorUser']);

        // 1) Template download returns UTF-8 BOM CSV
        $tplResp = $this->get('/api/ads/import/template')->assertOk();
        $tplContent = $tplResp->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $tplContent);
        $this->assertStringContainsString('العنوان', $tplContent);

        // 2) Upload CSV with 1 valid/warning row and 1 broken row (missing price & unknown area)
        $csvBody = "\xEF\xBB\xBFالعنوان,المحافظة,المنطقة,السعر,وحدة السعر,عدد الغرف,مفروش,الوصف\n"
            ."شقة 3 غرف مفروشة سموحة قريبة من النادي,الأسكندرية,سموحة,15000,شهري,3,نعم,شقة واسعة 3 غرف مفروشة بالكامل في سموحة قريبة من الخدمات.\n"
            .",القاهرة,منطقة_غير_معروفة,0,شهري,2,لا,وصف قصير\n";

        $csvFile = UploadedFile::fake()->createWithContent('units.csv', $csvBody);

        $previewRes = $this->post('/api/ads/import/preview', [
            'file' => $csvFile,
        ], ['Accept' => 'application/json'])->assertOk();

        $previewRes->assertJsonPath('data.batch_stats.total', 2)
            ->assertJsonPath('data.batch_stats.error', 1);

        $rows = $previewRes->json('data.rows');
        $this->assertSame('warning', $rows[0]['status']);
        $this->assertSame((int) $fx['smouhaArea']->id, (int) $rows[0]['area_id']);
        $this->assertSame('error', $rows[1]['status']);

        // Fix row 2 inline and commit both rows
        $rows[1]['include'] = true;
        $rows[1]['title'] = 'شقة 2 غرفة معدلة في المعادي';
        $rows[1]['price'] = 11000;
        $rows[1]['city_id'] = $fx['cairoCity']->id;
        $rows[1]['area_id'] = $fx['maadiArea']->id;
        $rows[1]['description'] = 'شقة مفروشة بالكامل في المعادي بجوار المترو والخدمات الرئيسية.';

        $commitRes = $this->postJson('/api/ads/import/commit', [
            'source_type' => 'csv',
            'original_filename' => 'units.csv',
            'rows' => $rows,
        ])->assertCreated();

        $commitRes->assertJsonPath('data.imported_count', 2)
            ->assertJsonPath('data.skipped_count', 0);

        $batch = AdImportBatch::firstOrFail();
        $this->assertSame(2, $batch->imported_rows);
        $this->assertDatabaseHas('ads', [
            'import_batch_id' => $batch->id,
            'title' => 'شقة 2 غرفة معدلة في المعادي',
            'area_id' => $fx['maadiArea']->id,
            'status' => 'pending',
        ]);

        // 3) Admin can import via Filament ImportAds page directly on behalf of vendor
        $admin = AdminUser::create([
            'name' => 'أدمن الاستيراد',
            'email' => 'import-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        Livewire::test(ImportAds::class)
            ->assertOk()
            ->set('targetUserId', $fx['vendorUser']->id)
            ->set('rawText', 'استوديو مفروش في سموحة 8500 جنيه 1 غرفة')
            ->call('preview')
            ->call('commit');

        $this->assertDatabaseHas('ad_import_batches', [
            'user_id' => $fx['vendorUser']->id,
            'uploaded_by_admin_id' => $admin->id,
            'source_type' => 'text',
            'imported_rows' => 1,
        ]);
    }

    public function test_module3_stateful_ad_report_evidence_team_notes_warning_and_ban(): void
    {
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $fx = $this->seedRealEstateFixtures();

        $badAd = Ad::create([
            'user_id' => $fx['vendorUser']->id,
            'vendor_profile_id' => $fx['vendorProfile']->id,
            'marketplace_id' => $fx['marketplace']->id,
            'category_id' => $fx['apartmentsCat']->id,
            'area_id' => $fx['smouhaArea']->id,
            'title' => 'شقة محل شكوى لاختبار دورة البلاغ',
            'description' => 'وصف تفصيلي لشقة سكنية في سموحة لاختبار نظام الشكاوى المتكامل.',
            'price' => 13000,
            'price_unit' => 'monthly',
            'property_type' => PropertyType::Apartment->value,
            'status' => 'active',
        ]);

        // 1) Reporter submits report WITH evidence image -> gets tracking id + status label + reported_user_id
        Sanctum::actingAs($fx['reporterUser']);
        $reportRes = $this->post("/api/ads/{$badAd->id}/report", [
            'reason' => AdReportReason::ScamSuspected->value,
            'details' => 'طلب تحويل عربون فودافون كاش قبل المعاينة وإغلاق الهاتف.',
            'evidence_images' => [UploadedFile::fake()->image('proof.jpg', 400, 400)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $reportId = (int) $reportRes->json('data.id');
        $reportRes->assertJsonPath('data.status', AdReportStatus::Pending->value)
            ->assertJsonPath('data.status_label', 'جديد');

        $this->assertDatabaseHas('ad_reports', [
            'id' => $reportId,
            'ad_id' => $badAd->id,
            'reporter_id' => $fx['reporterUser']->id,
            'reported_user_id' => $fx['vendorUser']->id,
            'action_taken' => AdReportAction::None->value,
        ]);

        // 2) Reporter tracks report via GET /api/reports/my and GET /api/reports/{id}, stranger gets 404
        $this->getJson('/api/reports/my')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $reportId)
            ->assertJsonPath('data.items.0.ad.id', $badAd->id);

        $this->getJson("/api/reports/{$reportId}")->assertOk();

        Sanctum::actingAs($fx['otherUser']);
        $this->getJson("/api/reports/{$reportId}")->assertNotFound();

        // 3) Admin moves report to under_review, adds team note, issues warning, and finally bans advertiser
        $admin = AdminUser::create([
            'name' => 'أدمن البلاغات',
            'email' => 'reports-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        $report = AdReport::findOrFail($reportId);
        $reportService = app(AdReportService::class);

        $reportService->markUnderReview($report, 'جاري التواصل مع المبلّغ للتحقق من التحويل.', $admin->id);
        $this->assertDatabaseHas('ad_reports', ['id' => $reportId, 'status' => AdReportStatus::UnderReview->value]);
        $this->assertDatabaseHas('ad_report_notes', ['ad_report_id' => $reportId, 'admin_user_id' => $admin->id]);

        $reportService->confirmViolation(
            $report->fresh(),
            'تم ثبوت الاحتيال وحظر الحساب وإخفاء كل الإعلانات.',
            $admin->id,
            true,
            AdReportAction::UserBanned
        );

        $this->assertDatabaseHas('ad_reports', [
            'id' => $reportId,
            'status' => AdReportStatus::ConfirmedViolation->value,
            'action_taken' => AdReportAction::UserBanned->value,
        ]);
        $this->assertDatabaseHas('ads', ['id' => $badAd->id, 'status' => 'rejected', 'is_flagged' => true]);

        $fx['vendorUser']->refresh();
        $this->assertTrue((bool) $fx['vendorUser']->is_banned);

        // 4) Banned user cannot access ANY protected API (dashboard, matching, reports, etc.) nor log in (422)
        Sanctum::actingAs($fx['vendorUser']);
        $this->getJson('/api/reports/my')->assertStatus(403);
        $this->getJson('/api/dashboard/stats')->assertStatus(403);

        $this->postJson('/api/auth/login', [
            'login' => $fx['vendorUser']->phone,
            'password' => 'password',
        ])->assertStatus(422)->assertJsonValidationErrors(['login']);

        // Mass-assignment guard on User::$fillable throws MassAssignmentException under strict mode
        $this->assertFalse($fx['otherUser']->isBanned());
        $threwMassAssignment = false;
        try {
            $fx['otherUser']->fill(['is_banned' => true]);
        } catch (\Illuminate\Database\Eloquent\MassAssignmentException) {
            $threwMassAssignment = true;
        }
        $this->assertTrue($threwMassAssignment);
        $this->assertFalse($fx['otherUser']->isBanned());

        // Soft-deleted reported ad is still found via withTrashed during confirmation
        $softDeletedAd = Ad::create([
            'user_id' => $fx['otherUser']->id,
            'marketplace_id' => $fx['marketplace']->id,
            'category_id' => $fx['apartmentsCat']->id,
            'area_id' => $fx['smouhaArea']->id,
            'title' => 'إعلان محذوف مؤقتاً قبل المراجعة',
            'description' => 'وصف لإعلان أبلغ عنه مستخدم ثم حذفه المعلن قبل مراجعة الإدارة.',
            'price' => 11000,
            'price_unit' => 'monthly',
            'status' => 'active',
        ]);
        $trashedAdReport = $reportService->submitReport($softDeletedAd->id, [
            'reason' => AdReportReason::FakeListing->value,
            'details' => 'إعلان وهمي حُذف للتهرب من البلاغ.',
        ], $fx['reporterUser']->id);
        $softDeletedAd->delete();

        $reportService->confirmViolation($trashedAdReport, 'تأكيد على إعلان محذوف', $admin->id, true, AdReportAction::AdHidden);
        $this->assertDatabaseHas('ads', ['id' => $softDeletedAd->id, 'status' => 'rejected', 'is_flagged' => true]);

        // 5) Filament AdReports table renders cleanly with new columns
        Livewire::test(ListAdReports::class)
            ->assertOk()
            ->assertSee('حظر حساب المعلن');
    }
}
