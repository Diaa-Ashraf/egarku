<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Enums\PropertyType;
use App\Filament\Resources\AdReports\Pages\EditAdReport;
use App\Filament\Resources\AdReports\Pages\ListAdReports;
use App\Filament\Resources\Ads\Pages\ImportAds;
use App\Filament\Resources\Users\Pages\ListUsers;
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

        // Seed 5 active monthly ads in Smouha (avg 15,000 EGP/month) + 1 daily chalet + 1 extreme outlier
        foreach ([14000, 14500, 15000, 15500, 16000] as $idx => $price) {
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

        // Daily chalet and extreme 950,000 outlier must NOT distort the monthly apartment benchmark
        Ad::create([
            'user_id' => $fx['vendorUser']->id,
            'vendor_profile_id' => $fx['vendorProfile']->id,
            'marketplace_id' => $fx['marketplace']->id,
            'category_id' => $fx['apartmentsCat']->id,
            'area_id' => $fx['smouhaArea']->id,
            'title' => 'شاليه يومي في سموحة',
            'description' => 'وصف شاليه يومي لا يجب خلطه مع الشقق الشهرية.',
            'price' => 3800,
            'price_unit' => 'daily',
            'property_type' => PropertyType::Chalet->value,
            'status' => 'active',
        ]);
        Ad::create([
            'user_id' => $fx['vendorUser']->id,
            'vendor_profile_id' => $fx['vendorProfile']->id,
            'marketplace_id' => $fx['marketplace']->id,
            'category_id' => $fx['apartmentsCat']->id,
            'area_id' => $fx['smouhaArea']->id,
            'title' => 'قصر شاذ السعر في سموحة',
            'description' => 'وحدة شاذة السعر لا يجب أن ترفع متوسط الشقق.',
            'price' => 950000,
            'price_unit' => 'monthly',
            'property_type' => PropertyType::Apartment->value,
            'status' => 'active',
        ]);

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

    public function test_retest_fixes_sidi_gaber_unfurnished_insufficient_market_pending_ban_unban_and_report_ux(): void
    {
        $this->seed(RoleSeeder::class);
        $fx = $this->seedRealEstateFixtures();

        $sidiBishr = Area::create(['city_id' => $fx['alexCity']->id, 'name' => 'سيدى بشر']);
        $sidiGaber = Area::create(['city_id' => $fx['alexCity']->id, 'name' => 'سيدي جابر']);

        Sanctum::actingAs($fx['vendorUser']);

        // 1) Two-pass location matching: "سيدي جابر" must match Sidi Gaber (NOT Sidi Bishr)
        //    AND negative phrase "مش مفروشة" must yield is_furnished=false
        $importPreview = $this->postJson('/api/ads/import/preview', [
            'raw_text' => 'استوديو مش مفروشة في سيدي جابر 8000 جنيه',
        ])->assertOk();

        $previewRow = $importPreview->json('data.rows.0');
        $this->assertSame($sidiGaber->id, (int) $previewRow['area_id']);
        $this->assertNotSame($sidiBishr->id, (int) $previewRow['area_id']);
        $this->assertFalse((bool) $previewRow['is_furnished']);

        // 2) Draft generator returns exact Sidi Gaber + insufficient_data (< 5 monthly ads) with diff_pct=null
        Setting::set('ai_enabled', '0', 'ai');
        foreach ([9000, 11000] as $idx => $p) {
            Ad::create([
                'user_id' => $fx['vendorUser']->id,
                'vendor_profile_id' => $fx['vendorProfile']->id,
                'marketplace_id' => $fx['marketplace']->id,
                'category_id' => $fx['apartmentsCat']->id,
                'area_id' => $sidiGaber->id,
                'title' => "شقة سيدي جابر {$idx}",
                'description' => 'وصف تفصيلي لشقة سكنية في سيدي جابر قريبة من الترام.',
                'price' => $p,
                'price_unit' => 'monthly',
                'property_type' => PropertyType::Apartment->value,
                'status' => 'active',
            ]);
        }

        $draftRes = $this->postJson('/api/ads/ai-draft', [
            'prompt' => 'شقة بدون فرش غرفتين في سيدي جابر قريبة من الترام 10000',
        ])->assertOk();

        $draftRes->assertJsonPath('data.draft.area_id', (string) $sidiGaber->id)
            ->assertJsonPath('data.draft.is_furnished', false)
            ->assertJsonPath('data.market_comparison.verdict', 'insufficient_data')
            ->assertJsonPath('data.market_comparison.diff_pct', null);

        // Monthly price mentioning an annual contract must remain price_unit=monthly
        $monthlyAnnualContract = $this->postJson('/api/ads/ai-draft', [
            'prompt' => 'شقة 12000 شهرياً عقد سنوي في سيدي جابر غرفتين',
        ])->assertOk();
        $monthlyAnnualContract->assertJsonPath('data.draft.price_unit', 'monthly');

        // 3) Banning a user rejects BOTH active AND pending ads and truncates ban_reason to 500 chars
        $pendingAd = Ad::create([
            'user_id' => $fx['vendorUser']->id,
            'vendor_profile_id' => $fx['vendorProfile']->id,
            'marketplace_id' => $fx['marketplace']->id,
            'category_id' => $fx['apartmentsCat']->id,
            'area_id' => $sidiGaber->id,
            'title' => 'إعلان معلق للحساب المحظور',
            'description' => 'إعلان بحالة انتظار يجب رفضه تلقائياً عند حظر الحساب.',
            'price' => 12000,
            'price_unit' => 'monthly',
            'status' => 'pending',
        ]);

        $admin = AdminUser::create([
            'name' => 'أدمن الاختبار',
            'email' => 'retest-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        $reportService = app(AdReportService::class);
        $reportService->banUser($fx['vendorUser'], str_repeat('م', 600), $admin->id);

        $this->assertDatabaseHas('ads', ['id' => $pendingAd->id, 'status' => 'rejected']);
        $this->assertTrue($fx['vendorUser']->fresh()->isBanned());
        $this->assertSame(500, mb_strlen((string) $fx['vendorUser']->fresh()->ban_reason));

        // 4) Admin can unban from UsersTable and user can log in again
        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertSee('محظور')
            ->callTableAction('unban', $fx['vendorUser']);

        $this->assertFalse($fx['vendorUser']->fresh()->isBanned());

        $this->postJson('/api/auth/login', [
            'login' => $fx['vendorUser']->phone,
            'password' => 'password',
        ])->assertOk();

        // 5) Dismissed report shows "لا توجد مخالفة / أُغلق", hides internal admin_notes, and EditAdReport renders header actions
        $dismissedReport = $reportService->submitReport($pendingAd->id, [
            'reason' => AdReportReason::Unreachable->value,
            'details' => 'بلاغ تجريبي سيتم إغلاقه بالرفض.',
        ], $fx['reporterUser']->id);
        $reportService->dismiss($dismissedReport, 'ملاحظة داخلية لا تظهر للمبلغ', $admin->id);

        Livewire::test(ListAdReports::class)
            ->assertOk()
            ->assertSee('لا توجد مخالفة / أُغلق');

        Livewire::test(EditAdReport::class, ['record' => $dismissedReport->getRouteKey()])
            ->assertOk()
            ->assertSee('حفظ الملاحظات وملخص القرار فقط')
            ->assertSee('هذا البلاغ مغلق بالفعل.')
            ->assertDontSee('استخدم أزرار القرار أعلى الصفحة');

        Sanctum::actingAs($fx['reporterUser']);
        $this->getJson('/api/reports/my')
            ->assertOk()
            ->assertJsonPath('data.items.0.action_label', 'لا توجد مخالفة / أُغلق')
            ->assertJsonPath('data.items.0.resolution_note', null);
    }

    public function test_retest2_market_benchmark_keeps_same_property_type_and_labels_city_fallback(): void
    {
        $fx = $this->seedRealEstateFixtures();
        Setting::set('ai_enabled', '0', 'ai');
        Sanctum::actingAs($fx['vendorUser']);

        $nasrCity = Area::create(['city_id' => $fx['cairoCity']->id, 'name' => 'مدينة نصر']);

        // Incompatible property types in Cairo must NEVER pollute an apartment benchmark
        foreach ([
            ['type' => PropertyType::Villa->value, 'price' => 54000],
            ['type' => PropertyType::Office->value, 'price' => 38000],
            ['type' => PropertyType::Duplex->value, 'price' => 46000],
            ['type' => PropertyType::Apartment->value, 'price' => 18000],
        ] as $idx => $item) {
            Ad::create([
                'user_id' => $fx['vendorUser']->id,
                'vendor_profile_id' => $fx['vendorProfile']->id,
                'marketplace_id' => $fx['marketplace']->id,
                'category_id' => $fx['apartmentsCat']->id,
                'area_id' => $nasrCity->id,
                'title' => "إعلان القاهرة {$idx}",
                'description' => 'وصف تجريبي لإعلان في القاهرة بغرض اختبار مقارنة السوق.',
                'price' => $item['price'],
                'price_unit' => 'monthly',
                'property_type' => $item['type'],
                'status' => 'active',
            ]);
        }

        // Only 1 apartment in Cairo and 0 in Maadi -> insufficient_data with explicit city fallback wording
        $limitedRes = $this->postJson('/api/ads/ai-draft', [
            'prompt' => 'شقة 3 غرف في المعادي 15000 جنيه في الشهر',
        ])->assertOk();

        $limitedRes->assertJsonPath('data.market_comparison.verdict', 'insufficient_data')
            ->assertJsonPath('data.market_comparison.sample_count', 1)
            ->assertJsonPath('data.market_comparison.diff_pct', null);
        $this->assertStringContainsString(
            'لا توجد بيانات كافية في المعادي — المقارنة بمتوسط القاهرة',
            (string) $limitedRes->json('data.market_comparison.summary')
        );

        // Add 4 more Cairo monthly apartments (total 5 apartments, avg = 16000; villa/office/duplex excluded)
        foreach ([14000, 15000, 16000, 17000] as $idx => $price) {
            Ad::create([
                'user_id' => $fx['vendorUser']->id,
                'vendor_profile_id' => $fx['vendorProfile']->id,
                'marketplace_id' => $fx['marketplace']->id,
                'category_id' => $fx['apartmentsCat']->id,
                'area_id' => $nasrCity->id,
                'title' => "شقة القاهرة {$idx}",
                'description' => 'وصف تجريبي لشقة شهرية في القاهرة للمقارنة السعرية الدقيقة.',
                'price' => $price,
                'price_unit' => 'monthly',
                'property_type' => PropertyType::Apartment->value,
                'status' => 'active',
            ]);
        }

        $cityFallbackRes = $this->postJson('/api/ads/ai-draft', [
            'prompt' => 'شقة 3 غرف في المعادي 15000 جنيه في الشهر',
        ])->assertOk();

        $cityFallbackRes->assertJsonPath('data.market_comparison.verdict', 'competitive')
            ->assertJsonPath('data.market_comparison.sample_count', 5)
            ->assertJsonPath('data.market_comparison.avg_monthly_price', 16000);
        $summary = (string) $cityFallbackRes->json('data.market_comparison.summary');
        $this->assertStringContainsString('لا توجد بيانات كافية في المعادي — المقارنة بمتوسط القاهرة', $summary);
        $this->assertStringContainsString('شقة', $summary);
    }
}
