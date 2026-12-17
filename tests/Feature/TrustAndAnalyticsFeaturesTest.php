<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AdReportReason;
use App\Enums\ContractPaymentStatus;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\CorporateAccountStatus;
use App\Enums\VerificationType;
use App\Filament\Resources\Ads\Pages\CreateAd;
use App\Filament\Resources\Ads\Pages\EditAd;
use App\Filament\Resources\Ads\Pages\ListAds;
use App\Filament\Resources\FeaturedPurchases\Pages\ListFeaturedPurchases;
use App\Filament\Resources\RentalContracts\Pages\EditRentalContract;
use App\Filament\Widgets\StatsOverview;
use App\Livewire\AdminHeaderNotifications;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\ContactLog;
use App\Models\ContractPayment;
use App\Models\CorporateAccount;
use App\Models\FeaturedPurchase;
use App\Models\FeatureFlag;
use App\Models\Marketplace;
use App\Models\Plan;
use App\Models\RentalContract;
use App\Models\RoomListing;
use App\Models\ServicePrice;
use App\Models\Setting;
use App\Models\TenantMatchProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VerificationRequest;
use App\Repositories\ChatRepository;
use App\Services\ChatService;
use App\Services\MatchingService;
use App\Services\VerificationService;
use Database\Seeders\FeatureFlagSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class TrustAndAnalyticsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function seedVendorAndMarket(): array
    {
        $vendorUser = User::factory()->create(['phone' => '01012345678']);
        $clientUser = User::factory()->create(['name' => 'مستأجر جاد', 'phone' => '01099998888']);
        $strangerUser = User::factory()->create(['name' => 'مستخدم لم يتواصل', 'phone' => '01077776666']);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);
        $marketplace = Marketplace::create(['name' => 'عقارات', 'slug' => 'real-estate', 'is_active' => true]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق',
            'slug' => 'apartments',
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب المعادي العقاري',
            'advertiser_role' => 'owner',
            'work_phone' => '01012345678',
            'whatsapp' => '01012345678',
        ]);

        return [$vendorUser, $clientUser, $strangerUser, $city, $area, $marketplace, $category, $vendor];
    }

    public function test_pre_publish_quality_checklist_enforces_images_description_and_phone(): void
    {
        Storage::fake('public');
        [, , , , $area, $marketplace, $category] = $this->seedVendorAndMarket();

        $userWithoutPhone = User::factory()->create(['phone' => null]);
        Sanctum::actingAs($userWithoutPhone);

        $this->postJson('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة تجربة',
            'description' => 'وصف قصير',
            'price' => 0,
            'images' => [UploadedFile::fake()->image('one.jpg')],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['description', 'price', 'images', 'contact_phone']);

        $validOwner = User::factory()->create(['phone' => '01011223344']);
        VendorProfile::create([
            'user_id' => $validOwner->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مالك موثق',
            'advertiser_role' => 'owner',
            'work_phone' => '01011223344',
        ]);
        Sanctum::actingAs($validOwner);

        $this->postJson('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة سوبر لوكس بجوار مترو المعادي',
            'description' => 'شقة مميزة جداً للإيجار الشهري مساحتها واسعة ومكيفة بالكامل وقريبة من الخدمات.',
            'price' => 15000,
            'price_unit' => 'monthly',
            'images' => [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
            ],
        ])->assertCreated();
    }

    public function test_verified_listing_approval_sets_flag_on_ad(): void
    {
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة للتوثيق',
            'description' => 'وصف طويل وواضح لشقة حقيقية متاحة للإيجار الشهري في المعادي.',
            'price' => 14000,
            'status' => 'active',
        ]);

        $vr = VerificationRequest::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'ad_id' => $ad->id,
            'verification_type' => VerificationType::ListingProof->value,
            'documents' => ['verifications/test.jpg'],
            'status' => 'pending',
        ]);

        app(VerificationService::class)->approve($vr);

        $ad->refresh();
        $this->assertTrue((bool) $ad->is_verified_listing);
        $this->assertNotNull($ad->verified_listing_at);
    }

    public function test_usage_events_response_score_and_verified_ratings_work_end_to_end(): void
    {
        [$vendorUser, $clientUser, $strangerUser, , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة في سرايات المعادي',
            'description' => 'شقة رائعة واسعة وقريبة من الكورنيش ومتاحة للمعاينة الفورية.',
            'price' => 17000,
            'status' => 'active',
        ]);

        // Unverified stranger cannot rate the vendor
        Sanctum::actingAs($strangerUser);
        $this->postJson("/api/vendors/{$vendor->id}/reviews", [
            'rating' => 5,
            'comment' => 'تقييم وهمي بدون أي تواصل سابق على المنصة.',
        ])->assertStatus(403);

        // Client views and clicks WhatsApp, logging UsageEvent + ContactLog
        Sanctum::actingAs($clientUser);
        $this->getJson("/api/ads/{$ad->id}")->assertOk();
        $this->postJson("/api/ads/{$ad->id}/contact", ['type' => 'whatsapp'])->assertOk();
        $this->getJson('/api/search?q=عبارة_غير_موجودة_نهائيا')->assertOk();

        $this->assertDatabaseHas('usage_events', ['event_type' => 'ad_view', 'ad_id' => $ad->id]);
        $this->assertDatabaseHas('usage_events', ['event_type' => 'whatsapp_click', 'ad_id' => $ad->id]);
        $this->assertDatabaseHas('usage_events', ['event_type' => 'zero_result_search']);

        // Vendor updates CRM lead -> stamps first_responded_at and updates response stats
        $lead = ContactLog::where('ad_id', $ad->id)->where('user_id', $clientUser->id)->firstOrFail();
        DB::table('contact_logs')->where('id', $lead->id)->update(['created_at' => now()->subMinutes(20)]);

        Sanctum::actingAs($vendorUser);
        $this->patchJson("/api/dashboard/crm/leads/{$lead->id}", [
            'lead_status' => 'contacted',
        ])->assertOk();

        $lead->refresh();
        $vendor->refresh();
        $this->assertNotNull($lead->first_responded_at);
        $this->assertNotNull($vendor->avg_response_minutes);
        $this->assertSame(100, (int) $vendor->response_rate);

        // Foreign ad_id cannot be attached to another vendor's review
        $otherAd = Ad::create([
            'user_id' => $strangerUser->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان معلن آخر',
            'description' => 'إعلان لا ينتمي للمعلن المستهدف بالتقييم لاختبار التحقق.',
            'price' => 10000,
            'status' => 'active',
        ]);

        // Verified client cannot bind foreign ad_id (422), then succeeds on own review
        Sanctum::actingAs($clientUser);
        $this->postJson("/api/vendors/{$vendor->id}/reviews", [
            'rating' => 5,
            'comment' => 'محاولة ربط التقييم بإعلان غير تابع للمعلن.',
            'ad_id' => $otherAd->id,
        ])->assertStatus(422);

        $this->postJson("/api/vendors/{$vendor->id}/reviews", [
            'rating' => 5,
            'comment' => 'معلن محترم وسريع جداً في الرد والمعاينة.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_verified_interaction', true);
    }

    public function test_availability_check_and_weekly_digest_endpoints(): void
    {
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $staleToPrompt = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان قديم يحتاج سؤال',
            'description' => 'وصف متكامل لإعلان يحتاج تأكيد توفر دوري.',
            'price' => 9000,
            'status' => 'active',
            'last_availability_confirmed_at' => now()->subDays(15),
        ]);

        $expiredPromptToHide = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'إعلان لم يؤكد خلال 72 ساعة',
            'description' => 'وصف متكامل لإعلان انتهت مهلة الرد عليه.',
            'price' => 11000,
            'status' => 'active',
            'last_availability_confirmed_at' => now()->subDays(20),
            'availability_prompted_at' => now()->subHours(75),
        ]);

        Artisan::call('ads:check-availability');

        $staleToPrompt->refresh();
        $expiredPromptToHide->refresh();

        $this->assertNotNull($staleToPrompt->availability_prompted_at);
        $this->assertSame('expired', $expiredPromptToHide->status);
        $this->assertNotNull($expiredPromptToHide->auto_hidden_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $vendorUser->id,
            'type' => 'availability_check',
            'related_id' => $staleToPrompt->id,
        ]);

        // Vendor confirms availability -> restores paused auto-hidden ad to active
        Sanctum::actingAs($vendorUser);
        $this->postJson("/api/dashboard/ads/{$expiredPromptToHide->id}/confirm-availability")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $expiredPromptToHide->refresh();
        $this->assertSame('active', $expiredPromptToHide->status);
        $this->assertNull($expiredPromptToHide->auto_hidden_at);

        // Weekly digest endpoint returns structure cleanly
        $this->getJson('/api/dashboard/weekly-digest')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'period_days',
                    'views_count',
                    'total_clicks',
                    'top_demand_areas',
                    'recommendation',
                ],
            ]);
    }

    public function test_one_step_room_listing_creation_inside_ad_store(): void
    {
        Storage::fake('public');
        [$vendorUser, , , , $area, $marketplace, $category] = $this->seedVendorAndMarket();

        Sanctum::actingAs($vendorUser);

        // Invalid room validation returns Arabic errors (422)
        $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة غير مكتملة',
            'description' => 'غرفة مستقلة بحمام خاص قريبة من المواصلات وشاملة الإنترنت والكهرباء.',
            'price' => 4500,
            'is_room_rental' => 'invalid-bool',
            'room_type' => 'invalid_room_type',
            'bed_count' => 99,
            'gender_preference' => 'invalid_gender',
            'utilities_included' => 'not-bool',
            'images' => [
                UploadedFile::fake()->image('bad-1.jpg', 800, 600),
                UploadedFile::fake()->image('bad-2.jpg', 800, 600),
                UploadedFile::fake()->image('bad-3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['is_room_rental', 'room_type', 'bed_count', 'gender_preference', 'utilities_included']);

        // 1-step creation via is_room_rental = true and utilities_included = false
        $response = $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة ماستر فندقية للمغتربين',
            'description' => 'غرفة مستقلة بحمام خاص قريبة من المواصلات وشاملة الإنترنت والكهرباء.',
            'price' => 4500,
            'price_unit' => 'monthly',
            'is_room_rental' => true,
            'room_type' => 'master_suite',
            'bed_count' => 2,
            'gender_preference' => 'male_only',
            'utilities_included' => false,
            'images' => [
                UploadedFile::fake()->image('r1.jpg', 800, 600),
                UploadedFile::fake()->image('r2.jpg', 800, 600),
                UploadedFile::fake()->image('r3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.ad.property_type', 'room')
            ->assertJsonPath('data.ad.room_listing.room_type', 'master_suite')
            ->assertJsonPath('data.ad.room_listing.bed_count', 2)
            ->assertJsonPath('data.ad.room_listing.utilities_included', false);

        $this->assertDatabaseHas('room_listings', [
            'host_user_id' => $vendorUser->id,
            'room_type' => 'master_suite',
            'bed_count' => 2,
            'gender_preference' => 'male_only',
            'utilities_included' => 0,
            'monthly_rent' => 4500,
            'is_active' => 1,
        ]);

        // Also creates RoomListing automatically when property_type === 'room' without explicit is_room_rental
        $propertyTypeRoomResponse = $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة مفروشة في المهندسين',
            'description' => 'غرفة هادئة وقريبة من جامعة القاهرة ومتاحة للمعاينة اليوم.',
            'price' => 3800,
            'property_type' => 'room',
            'images' => [
                UploadedFile::fake()->image('p1.jpg', 800, 600),
                UploadedFile::fake()->image('p2.jpg', 800, 600),
                UploadedFile::fake()->image('p3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json']);

        $propertyTypeRoomResponse->assertCreated()
            ->assertJsonPath('data.ad.room_listing.room_type', 'private_room');
    }

    public function test_filament_admin_create_and_edit_ad_syncs_one_step_room_listing(): void
    {
        $admin = AdminUser::create([
            'name' => 'أدمن الغرف',
            'email' => 'rooms-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->seed(RoleSeeder::class);
        $admin->assignRole('super_admin');

        [$vendorUser, , , , $area, $marketplace, $category] = $this->seedVendorAndMarket();

        $this->actingAs($admin, 'admin');

        Livewire::test(CreateAd::class)
            ->fillForm([
                'user_id' => $vendorUser->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $area->id,
                'title' => 'غرفة سكنية من لوحة الأدمن',
                'price' => 3200,
                'description' => 'غرفة مفروشة بالكامل قريبة من المترو والجامعة مع إنترنت سريع.',
                'status' => 'active',
                'is_room_rental' => true,
                'room_type' => 'shared_room',
                'bed_count' => 3,
                'gender_preference' => 'female_only',
                'utilities_included' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ad = Ad::query()->where('title', 'غرفة سكنية من لوحة الأدمن')->firstOrFail();
        $this->assertSame('room', $ad->property_type);

        $this->assertDatabaseHas('room_listings', [
            'ad_id' => $ad->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'shared_room',
            'bed_count' => 3,
            'gender_preference' => 'female_only',
            'utilities_included' => 0,
            'monthly_rent' => 3200,
            'is_active' => 1,
        ]);

        // EditAd loads existing room data and updates it on save
        Livewire::test(EditAd::class, ['record' => $ad->getRouteKey()])
            ->assertFormSet([
                'is_room_rental' => true,
                'room_type' => 'shared_room',
                'bed_count' => 3,
                'gender_preference' => 'female_only',
                'utilities_included' => false,
            ])
            ->fillForm([
                'price' => 3900,
                'room_type' => 'master_suite',
                'bed_count' => 1,
                'utilities_included' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('room_listings', [
            'ad_id' => $ad->id,
            'room_type' => 'master_suite',
            'bed_count' => 1,
            'utilities_included' => 1,
            'monthly_rent' => 3900,
            'is_active' => 1,
        ]);

        // Disabling is_room_rental deactivates RoomListing safely without deleting it
        Livewire::test(EditAd::class, ['record' => $ad->getRouteKey()])
            ->fillForm([
                'is_room_rental' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $room = RoomListing::query()->where('ad_id', $ad->id)->firstOrFail();
        $this->assertFalse($room->is_active);
    }

    public function test_ai_chat_supports_gemini_provider_and_real_db_fallbacks_for_market_and_vendor(): void
    {
        $this->seed(RoleSeeder::class);
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة ديلوكس بالإيجار في المعادي',
            'description' => 'شقة سوبر لوكس مكيفة وقريبة من المحطة.',
            'price' => 14000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'views_count' => 80,
            'contacts_count' => 1,
        ]);

        // 1. When external GLM returns 429, /api/chat returns real DB market analysis + active ads (never canned placeholder)
        Setting::set('ai_enabled', true, 'ai');
        Setting::set('ai_provider', 'glm', 'ai');
        Setting::set('glm_api_key', 'test-glm-key', 'ai');

        Http::fake([
            'open.bigmodel.cn/*' => Http::response(['error' => ['message' => 'Insufficient balance']], 429),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'تحليل جيميني: يوجد وحدة ممتازة في المعادي بسعر 14,000 ج.م.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $marketFallback = $this->postJson('/api/chat', [
            'message' => 'عايز احلل السوق',
        ]);

        $marketFallback->assertOk()
            ->assertJsonPath('data.fallback', true)
            ->assertJsonPath('data.market_summary.total_active_ads', 1)
            ->assertJsonPath('data.ads.0.title', 'شقة ديلوكس بالإيجار في المعادي');

        $replyText = (string) $marketFallback->json('data.reply');
        $this->assertStringContainsString('تحليل السوق الحالي', $replyText);
        $this->assertStringContainsString('14,000', $replyText);
        $this->assertStringNotContainsString('لقد راجعنا طلبك', $replyText);

        // 2. Switching provider to Gemini routes requests cleanly to Google Gemini API
        Setting::set('ai_provider', 'gemini', 'ai');
        Setting::set('gemini_api_key', 'test-gemini-key', 'ai');
        Setting::set('gemini_model', 'gemini-2.5-flash', 'ai');

        $geminiResp = $this->postJson('/api/chat', [
            'message' => 'رشحلي شقة في المعادي',
        ]);

        $geminiResp->assertOk()
            ->assertJsonPath('data.fallback', false)
            ->assertJsonPath('data.reply', 'تحليل جيميني: يوجد وحدة ممتازة في المعادي بسعر 14,000 ج.م.');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key'));

        // 3. Vendor analytics endpoint also provides real stats fallback when AI key is missing
        Setting::set('ai_provider', 'openai', 'ai');
        Setting::set('openai_api_key', '', 'ai');

        Sanctum::actingAs($vendorUser);

        $vendorResp = $this->postJson('/api/chat/vendor', [
            'message' => 'حلل ليا اعلاناتي',
        ]);

        $vendorResp->assertOk()
            ->assertJsonPath('data.fallback', true)
            ->assertJsonPath('data.stats.total_ads', 1)
            ->assertJsonPath('data.stats.total_views', 80);

        $vendorReply = (string) $vendorResp->json('data.reply');
        $this->assertStringContainsString('ملخص أداء إعلاناتك الفعلي', $vendorReply);
        $this->assertStringContainsString('80 مشاهدة', $vendorReply);
    }

    public function test_qa_audit_price_normalization_bedrooms_phone_validation_ai_constraints_and_forgot_password(): void
    {
        [$vendorUser, $clientUser, , $city, $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $dailyChalet = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شاليه يومي بالساحل',
            'description' => 'شاليه مميز بإطلالة بحرية وتجهيز كامل للإيجار اليومي.',
            'price' => 3800,
            'price_unit' => 'daily',
            'property_type' => 'chalet',
            'bedrooms_count' => 2,
            'is_featured' => true,
            'status' => 'active',
        ]);

        $monthlyApartment = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة شهرية مناسبة للميزانية',
            'description' => 'شقة نظيفة غرفتين في موقع حيوي قريب من كل الخدمات.',
            'price' => 7000,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'bedrooms_count' => 2,
            'is_featured' => true,
            'status' => 'active',
        ]);

        $fiveBedroomVilla = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'فيلا فاخرة 5 غرف',
            'description' => 'فيلا مستقلة 5 غرف بحديقة خاصة وحمام سباحة.',
            'price' => 85000,
            'price_unit' => 'monthly',
            'property_type' => 'villa',
            'bedrooms_count' => 5,
            'status' => 'active',
        ]);

        // 1. MatchingService normalizes daily (3800*30 = 114000) vs monthly (12000 budget)
        $profile = TenantMatchProfile::create([
            'user_id' => $clientUser->id,
            'title' => 'ميزانية 12 ألف شهرياً',
            'marketplace_id' => $marketplace->id,
            'city_id' => $city->id,
            'budget_max' => 12000,
            'price_unit' => 'monthly',
            'is_active' => true,
        ]);

        $matchingService = app(MatchingService::class);
        $dailyEval = $matchingService->scoreAdAgainstProfile($dailyChalet, $profile);
        $monthlyEval = $matchingService->scoreAdAgainstProfile($monthlyApartment, $profile);

        $this->assertContains('خارج نطاق الميزانية', $dailyEval['unmatched_reasons']);
        $this->assertNotContains('مطابق للميزانية', $dailyEval['matched_reasons']);
        $this->assertContains('مطابق للميزانية', $monthlyEval['matched_reasons']);

        // 2. Normalized price_asc sort puts 7000/month before 3800/day, and bedrooms=4 includes 5-bedroom villas
        $sortedResp = $this->getJson("/api/marketplace/{$marketplace->slug}/ads?sort=price_asc");
        $sortedResp->assertOk();
        $sortedIds = collect($sortedResp->json('data'))->pluck('id')->all();
        $this->assertSame($monthlyApartment->id, $sortedIds[0]);
        $this->assertContains($dailyChalet->id, $sortedIds);
        $this->assertTrue(array_search($monthlyApartment->id, $sortedIds, true) < array_search($dailyChalet->id, $sortedIds, true));

        $featuredResp = $this->getJson('/api/featured-ads?sort=price_asc');
        $featuredResp->assertOk();
        $featuredIds = collect($featuredResp->json('data'))->pluck('id')->all();
        $this->assertTrue(
            array_search($monthlyApartment->id, $featuredIds, true) < array_search($dailyChalet->id, $featuredIds, true)
        );

        $bedroomsResp = $this->getJson('/api/search?bedrooms=4');
        $bedroomsResp->assertOk();
        $bedroomIds = collect($bedroomsResp->json('data.ads'))->pluck('id')->all();
        $this->assertContains($fiveBedroomVilla->id, $bedroomIds);

        // 3. Phone validation rejects fake "123" on Register, Waitlist & Vendor update, and forgot+reset password work end-to-end
        $this->postJson('/api/auth/register', [
            'name' => 'Test Fake Phone',
            'phone' => '123',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_vendor' => false,
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        FeatureFlag::firstOrCreate(
            ['key' => 'guaranteed_rent'],
            ['phase' => 2, 'status' => 'waitlist', 'name_ar' => 'تأجير مضمون', 'description_ar' => 'وصف']
        );

        $this->postJson('/api/waitlist', [
            'feature_key' => 'guaranteed_rent',
            'name' => 'عميل تجربة',
            'phone' => '123',
            'role_type' => 'tenant',
        ])->assertStatus(422)->assertJsonValidationErrors(['phone']);

        Sanctum::actingAs($vendorUser);
        $this->putJson('/api/vendor/profile', [
            'display_name' => 'مكتب تجربة',
            'whatsapp' => '123',
            'work_phone' => '123',
        ])->assertStatus(422)->assertJsonValidationErrors(['whatsapp', 'work_phone']);

        Notification::fake();
        $this->postJson('/api/auth/forgot-password', [
            'email' => $clientUser->email,
        ])->assertOk()->assertJsonPath('status', true);

        $resetToken = null;
        Notification::assertSentTo($clientUser, ResetPassword::class, function (ResetPassword $notification) use (&$resetToken) {
            $resetToken = $notification->token;

            return true;
        });

        $this->assertNotNull($resetToken);

        $this->postJson('/api/auth/reset-password', [
            'token' => $resetToken,
            'email' => $clientUser->email,
            'password' => 'newPassword123',
            'password_confirmation' => 'newPassword123',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertTrue(Hash::check('newPassword123', (string) $clientUser->fresh()->password));

        // 4. AI assistant constrained search respects property type, budget/city/bedrooms and discloses non-exact fallback
        Setting::set('ai_enabled', false, 'ai');
        $constrainedOk = $this->postJson('/api/chat', [
            'message' => 'عايز شقة غرفتين في القاهرة بحد اقصى 15000',
        ]);
        $constrainedOk->assertOk()
            ->assertJsonPath('data.ads.0.id', $monthlyApartment->id);

        $unmatchedSearch = $this->postJson('/api/chat', [
            'message' => 'عايز فيلا 4 غرف في القاهرة بحد اقصى 5000',
        ]);
        $unmatchedSearch->assertOk();
        $this->assertStringContainsString('لم نجد وحدات مطابقة لكل شروطك بدقة', (string) $unmatchedSearch->json('data.reply'));
        $this->assertGreaterThan(0, count($unmatchedSearch->json('data.ads') ?? []));

        City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $emptyCitySearch = $this->postJson('/api/chat', [
            'message' => 'عايز شقة في الإسكندرية',
        ]);
        $emptyCitySearch->assertOk()
            ->assertJsonCount(0, 'data.ads');
    }

    public function test_vendor_ai_chat_returns_question_specific_fallback_for_views_and_conversion(): void
    {
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'فيلا توين هاوس بمسبح خاص',
            'description' => 'وصف العقار تفصيلي للفيلا بمسبح خاص وتجهيز كامل.',
            'price' => 25000,
            'price_unit' => 'monthly',
            'property_type' => 'villa',
            'status' => 'active',
            'views_count' => 267,
            'contacts_count' => 8,
            'is_featured' => false,
        ]);

        Setting::set('ai_provider', 'openai', 'ai');
        Setting::set('openai_api_key', '', 'ai');

        Sanctum::actingAs($vendorUser);

        $viewsResp = $this->postJson('/api/chat/vendor', [
            'message' => 'تحسين المشاهدات',
        ]);

        $viewsResp->assertOk()
            ->assertJsonPath('data.fallback', true);
        $viewsReply = (string) $viewsResp->json('data.reply');
        $this->assertStringContainsString('خطة تحسين وزيادة مشاهدات إعلاناتك', $viewsReply);
        $this->assertStringNotContainsString('ملخص أداء إعلاناتك الفعلي', $viewsReply);

        $convResp = $this->postJson('/api/chat/vendor', [
            'message' => 'كيف أرفع نسبة التواصل؟',
        ]);

        $convResp->assertOk()
            ->assertJsonPath('data.fallback', true);
        $convReply = (string) $convResp->json('data.reply');
        $this->assertStringContainsString('تحليل تحويل المشاهدات إلى تواصل', $convReply);
    }

    public function test_subscription_checkout_requires_manual_transfer_proof_prevents_duplicates_and_exposes_pending_status(): void
    {
        [$vendorUser, , , , , , , $vendor] = $this->seedVendorAndMarket();

        $plan = Plan::create([
            'name' => 'باقة المالك المباشر',
            'slug' => 'owner-direct-plan',
            'target_audience' => 'owner',
            'ad_limit' => 5,
            'featured_limit' => 1,
            'price' => 299,
            'duration_days' => 30,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Setting::set('vodafone_number', '01099887766', 'payment');
        Setting::set('instapay_number', 'ejarku@instapay', 'payment');
        Storage::fake('public');

        Sanctum::actingAs($vendorUser);

        // Missing reference & proof_image must fail validation with 422
        $invalidResp = $this->postJson('/api/subscribe', [
            'plan_id' => $plan->id,
            'method' => 'instapay',
        ]);

        $invalidResp->assertStatus(422)
            ->assertJsonValidationErrors(['reference', 'proof_image']);

        // Submitting valid transfer reference and receipt image succeeds
        $validResp = $this->post('/api/subscribe', [
            'plan_id' => $plan->id,
            'method' => 'instapay',
            'reference' => 'IPN-99221144',
            'proof_image' => UploadedFile::fake()->image('receipt.jpg'),
            'notes' => 'تم التحويل من تطبيق البنك',
        ], ['Accept' => 'application/json']);

        $validResp->assertOk()
            ->assertJsonPath('data.method', 'instapay')
            ->assertJsonPath('data.reference', 'IPN-99221144');

        $tx = Transaction::where('vendor_profile_id', $vendor->id)->latest('id')->first();
        $this->assertNotNull($tx);
        $this->assertSame('pending', $tx->status);
        $this->assertSame('IPN-99221144', $tx->reference);
        $this->assertNotEmpty($tx->proof_image);
        Storage::disk('public')->assertExists($tx->proof_image);

        // Duplicate pending subscription for same plan is blocked with 422
        $duplicateResp = $this->post('/api/subscribe', [
            'plan_id' => $plan->id,
            'method' => 'instapay',
            'reference' => 'IPN-99221199',
            'proof_image' => UploadedFile::fake()->image('receipt2.jpg'),
        ], ['Accept' => 'application/json']);

        $duplicateResp->assertStatus(422);

        // Subscription dashboard endpoint returns pending_subscription & live payment channels
        $subResp = $this->getJson('/api/dashboard/subscription');
        $subResp->assertOk()
            ->assertJsonPath('data.pending_subscription.plan_id', $plan->id)
            ->assertJsonPath('data.pending_subscription.reference', 'IPN-99221144')
            ->assertJsonPath('data.payment_channels.vodafone_cash', '01099887766')
            ->assertJsonPath('data.payment_channels.instapay', 'ejarku@instapay');
    }

    public function test_old_rent_estimator_returns_real_market_range_and_fallbacks(): void
    {
        [$vendorUser, , , $city, $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();
        $otherArea = Area::create(['city_id' => $city->id, 'name' => 'مدينة نصر']);

        foreach ([6000, 8000, 10000] as $idx => $price) {
            Ad::create([
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $area->id,
                'title' => "شقة مرجعية #{$idx}",
                'description' => 'وصف تفصيلي للوحدة المرجعية في التقدير السوقي.',
                'price' => $price,
                'price_unit' => 'monthly',
                'property_type' => 'apartment',
                'bedrooms_count' => 2,
                'is_furnished' => false,
                'status' => 'active',
            ]);
        }

        // Exact area match -> 3 units, avg 8000, recommended 7200..8800
        $exactResp = $this->getJson("/api/old-rent/estimate?city_id={$city->id}&area_id={$area->id}&bedrooms_count=2&property_type=apartment&is_furnished=0");
        $exactResp->assertOk()
            ->assertJsonPath('data.scope_level', 'exact')
            ->assertJsonPath('data.sample_count', 3)
            ->assertJsonPath('data.avg_rent', 8000)
            ->assertJsonPath('data.recommended_min', 7200)
            ->assertJsonPath('data.recommended_max', 8800);

        // Empty area falls back to city scope automatically
        $cityFallbackResp = $this->getJson("/api/old-rent/estimate?city_id={$city->id}&area_id={$otherArea->id}&bedrooms_count=2&property_type=apartment");
        $cityFallbackResp->assertOk()
            ->assertJsonPath('data.scope_level', 'city')
            ->assertJsonPath('data.sample_count', 3)
            ->assertJsonPath('data.avg_rent', 8000);
        // Daily listing must not pollute monthly market averages or sample_ads
        Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $otherArea->id,
            'title' => 'شاليه يومي غير شهري',
            'description' => 'وحدة يومية خارج نطاق حسابات الإيجار الشهري.',
            'price' => 500,
            'price_unit' => 'daily',
            'property_type' => 'chalet',
            'bedrooms_count' => 1,
            'status' => 'active',
        ]);

        // Empty city falls back to market-wide monthly stats cleanly without mixing daily ads
        $emptyCity = City::create(['name' => 'الإسكندرية', 'country' => 'EG']);
        $marketFallbackResp = $this->getJson("/api/old-rent/estimate?city_id={$emptyCity->id}&property_type=apartment");
        $marketFallbackResp->assertOk()
            ->assertJsonPath('data.scope_level', 'market')
            ->assertJsonPath('data.sample_count', 3)
            ->assertJsonPath('data.avg_rent', 8000);

        foreach ($marketFallbackResp->json('data.sample_ads') ?? [] as $sampleAd) {
            $this->assertSame('monthly', $sampleAd['price_unit']);
        }
    }

    public function test_matching_tenants_endpoint_exposes_expected_frontend_contract(): void
    {
        $this->seed(FeatureFlagSeeder::class);
        [$vendorUser, $clientUser, , $city, $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مطابقة في الدقي',
            'description' => 'شقة نظيفة غرفتين متاحة فوراً للمستأجرين الجادين.',
            'price' => 9000,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'bedrooms_count' => 2,
            'is_furnished' => false,
            'status' => 'active',
        ]);

        TenantMatchProfile::create([
            'user_id' => $clientUser->id,
            'title' => 'مطلوب شقة غرفتين',
            'marketplace_id' => $marketplace->id,
            'city_id' => $city->id,
            'budget_max' => 11000,
            'bedrooms_min' => 2,
            'is_active' => true,
        ]);

        Sanctum::actingAs($vendorUser);
        $resp = $this->getJson("/api/dashboard/ads/{$ad->id}/matching-tenants");

        $resp->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'ad_id',
                    'matching_tenants' => [
                        '*' => ['match_profile_id', 'tenant_first_name', 'request_title', 'match_score', 'already_invited'],
                    ],
                ],
            ]);
    }

    public function test_qa6_fixes_finishing_vendor_profile_contracts_ai_and_filament_table(): void
    {
        Storage::fake('public');
        $this->seed(FeatureFlagSeeder::class);
        $this->seed(RoleSeeder::class);

        [$vendorUser, $clientUser, , $alexCity, $smouhaArea, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();
        $alexCity->update(['name' => 'الإسكندرية']);
        $smouhaArea->update(['name' => 'سموحة']);

        // 1) Critical #1: publishing ad with finishing_type=furnished succeeds (no 422)
        Sanctum::actingAs($vendorUser);
        $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouhaArea->id,
            'title' => 'شقة مفروش بالكامل في سموحة',
            'description' => 'شقة مفروشة بالكامل قريبة من جميع الخدمات والمواصلات ومجهزة للسكن الفوري.',
            'price' => 17500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'finishing_type' => 'furnished',
            'is_furnished' => true,
            'images' => [
                UploadedFile::fake()->image('f1.jpg', 800, 600),
                UploadedFile::fake()->image('f2.jpg', 800, 600),
                UploadedFile::fake()->image('f3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.ad.finishing_type', 'furnished');

        // Make that ad active and add a legacy row with null vendor_profile_id + same user_id
        Ad::query()->where('title', 'شقة مفروش بالكامل في سموحة')->update([
            'status' => 'active',
            'views_count' => 15,
            'contacts_count' => 4,
        ]);

        $nullProfileAdId = DB::table('ads')->insertGetId([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => null,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouhaArea->id,
            'title' => 'شقة تابعة للمعلن بدون ربط مباشر',
            'share_slug' => 'legacy-null-vp',
            'description' => 'إعلان نشط مملوك لنفس المستخدم ومرتبط عبر user_id فقط.',
            'price' => 9500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'availability_status' => 'available',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertGreaterThan(0, $nullProfileAdId);

        // 2) High #2: public vendor profile returns both active ads
        $vendorResp = $this->getJson("/api/vendors/{$vendor->id}");
        $vendorResp->assertOk()
            ->assertJsonPath('data.ads.total', 2);

        // 3) High #4: accepting room application exposes contract on GET /api/contracts (no ads.slug SQL error)
        $roomAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouhaArea->id,
            'title' => 'غرفة قريبة من جامعة الإسكندرية',
            'description' => 'غرفة نظيفة مجهزة بالكامل للطالبات والمغتربين.',
            'price' => 3500,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'status' => 'active',
        ]);

        $roomListing = RoomListing::create([
            'ad_id' => $roomAd->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'monthly_rent' => 3500,
            'deposit_amount' => 1500,
            'min_stay_months' => 3,
            'gender_preference' => 'any',
            'is_active' => true,
        ]);

        Sanctum::actingAs($clientUser);
        $applyResp = $this->postJson("/api/rooms/{$roomListing->id}/apply", [
            'move_in_date' => now()->addDays(5)->toDateString(),
            'stay_months' => 6,
            'occupation' => 'مهندس',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
        ])->assertCreated();

        $appId = (int) $applyResp->json('data.id');

        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        Sanctum::actingAs($vendorUser);
        $this->postJson("/api/dashboard/rooms/applications/{$appId}/accept")
            ->assertOk()
            ->assertJsonPath('data.application.status', 'contracted');

        Sanctum::actingAs($clientUser);
        $this->getJson('/api/contracts')
            ->assertOk()
            ->assertJsonPath('data.0.ad.share_slug', $roomAd->share_slug);

        // 4) Medium #7 & #8: customer AI avoids illogical out-of-budget/out-of-city chalet alternatives & vendor AI answers compound questions
        $northCoastCity = City::create(['name' => 'الساحل الشمالي', 'country' => 'EG']);
        $marassiArea = Area::create(['city_id' => $northCoastCity->id, 'name' => 'مراسي']);
        Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $marassiArea->id,
            'title' => 'شاليه صيفي فاخر في الساحل',
            'description' => 'شاليه فاخر بإطلالة مباشرة على البحر في مراسي.',
            'price' => 4500,
            'price_unit' => 'daily',
            'property_type' => 'chalet',
            'status' => 'active',
        ]);

        Setting::set('ai_enabled', '0');

        $customerChat = $this->postJson('/api/chat', [
            'message' => 'عايز شقة في سموحة بميزانية 8000',
            'marketplace_id' => $marketplace->id,
        ])->assertOk();

        // Only Smouha apartment within budget range would be valid; 17,500 (> 1.5x 8000) and North Coast chalet must NOT be suggested
        $returnedTitles = collect($customerChat->json('data.ads'))->pluck('title')->all();
        $this->assertNotContains('شاليه صيفي فاخر في الساحل', $returnedTitles);
        $this->assertNotContains('شقة مفروش بالكامل في سموحة', $returnedTitles);

        Sanctum::actingAs($vendorUser);
        $vendorCompoundChat = $this->postJson('/api/chat/vendor', [
            'message' => 'كام إعلان عندي وإجمالي المشاهدات والتواصل؟',
        ])->assertOk();

        $vendorReply = (string) $vendorCompoundChat->json('data.reply');
        $this->assertStringContainsString('إعلاناتك الحالية', $vendorReply);
        $this->assertStringContainsString('مشاهدة', $vendorReply);
        $this->assertStringContainsString('تواصل', $vendorReply);

        // 5) Minor #9: Filament table renders cleanly with data-empty-filters-badge attribute when 0 filters are active
        $admin = AdminUser::create([
            'name' => 'أدمن الاختبار',
            'email' => 'qa6-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        Livewire::test(ListAds::class)
            ->assertOk()
            ->assertSee('data-empty-filters-badge="true"', false);
    }

    public function test_qa7_room_manual_payment_dates_furnished_sync_room_edit_and_arabic_copy(): void
    {
        Storage::fake('public');
        $this->seed(FeatureFlagSeeder::class);

        [$vendorUser, $clientUser, , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        Setting::set('vodafone_number', '01099887766', 'payment');
        Setting::set('instapay_number', 'qa7@instapay', 'payment');
        Setting::set('ai_enabled', '0', 'ai');

        // 1) Medium #3: creating an ad with finishing_type=furnished sets is_furnished=true automatically
        Sanctum::actingAs($vendorUser);
        $furnishedResp = $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة مفروش بالكامل لاختبار التزامن',
            'description' => 'شقة مفروشة بالكامل قريبة من المترو والخدمات وجاهزة للسكن الفوري.',
            'price' => 11000,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'finishing_type' => 'furnished',
            'is_furnished' => false,
            'images' => [
                UploadedFile::fake()->image('u1.jpg', 800, 600),
                UploadedFile::fake()->image('u2.jpg', 800, 600),
                UploadedFile::fake()->image('u3.jpg', 800, 600),
            ],
        ], ['Accept' => 'application/json'])->assertCreated();

        $createdAdId = (int) $furnishedResp->json('data.ad.id');
        $this->assertTrue((bool) $furnishedResp->json('data.ad.is_furnished'));

        // 2) Medium #4: toggling is_room_rental via update endpoint creates & deactivates RoomListing
        $this->putJson("/api/ads/{$createdAdId}", [
            'is_room_rental' => true,
            'room_type' => 'master_suite',
            'bed_count' => 2,
            'gender_preference' => 'any',
            'utilities_included' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.room_listing.room_type', 'master_suite');

        $this->assertDatabaseHas('room_listings', [
            'ad_id' => $createdAdId,
            'is_active' => 1,
            'bed_count' => 2,
        ]);

        $this->putJson("/api/ads/{$createdAdId}", [
            'is_room_rental' => false,
        ])->assertOk();

        $this->assertDatabaseHas('room_listings', [
            'ad_id' => $createdAdId,
            'is_active' => 0,
        ]);

        // Activate ad cleanly to also verify Minor #6 Arabic singular phrasing in ChatService
        Ad::query()->where('id', $createdAdId)->update(['status' => 'active']);
        $singularChat = $this->postJson('/api/chat', [
            'message' => 'شقة في الدقي',
            'marketplace_id' => $marketplace->id,
        ])->assertOk();
        $this->assertStringContainsString('عرضاً واحداً', (string) $singularChat->json('data.reply'));

        // 3) Important #1, Medium #2, Minor #9: manual room payment + exact date:Y-m-d + withTrashed title in hostApplications
        $roomAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة اختبار الدفع والتاريخ الدقيق',
            'description' => 'غرفة مفروشة بالكامل قريبة من الجامعة ومتاحة فوراً.',
            'price' => 3500,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'status' => 'active',
        ]);

        $roomListing = RoomListing::create([
            'ad_id' => $roomAd->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'monthly_rent' => 3500,
            'deposit_amount' => 1000,
            'min_stay_months' => 1,
            'gender_preference' => 'any',
            'is_active' => true,
        ]);

        $moveInDate = '2026-12-19';
        Sanctum::actingAs($clientUser);
        $applyResp = $this->postJson("/api/rooms/{$roomListing->id}/apply", [
            'move_in_date' => $moveInDate,
            'stay_months' => 2,
            'occupation' => 'مهندس',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
        ])->assertCreated();

        $appId = (int) $applyResp->json('data.id');

        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        Sanctum::actingAs($vendorUser);
        $acceptResp = $this->postJson("/api/dashboard/rooms/applications/{$appId}/accept")->assertOk();
        $this->assertSame($moveInDate, $acceptResp->json('data.contract.start_date'));

        $paymentId = (int) $acceptResp->json('data.contract.payments.0.id');
        $this->assertGreaterThan(0, $paymentId);

        // Tenant pays using Vodafone Cash + proof screenshot; duplicate pending submission is blocked (422)
        Sanctum::actingAs($clientUser);
        $payResp = $this->post("/api/rooms/payments/{$paymentId}/pay", [
            'method' => 'vodafone_cash',
            'reference' => '01012345678',
            'proof_image' => UploadedFile::fake()->image('receipt.png', 600, 800),
            'notes' => 'تم التحويل من محفظتي',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertNotEmpty($payResp->json('data.transaction.proof_image'));
        $this->assertSame('01099887766', $payResp->json('data.checkout.payment_details.vodafone_cash'));

        $this->post("/api/rooms/payments/{$paymentId}/pay", [
            'method' => 'instapay',
            'reference' => 'user@instapay',
            'proof_image' => UploadedFile::fake()->image('dup.png', 600, 800),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->getJson('/api/rooms/applications/my')
            ->assertOk()
            ->assertJsonPath('payment_channels.vodafone_cash', '01099887766')
            ->assertJsonPath('data.0.contract.payments.0.transaction.status', 'pending');

        // Soft-delete the room ad -> host applications still retains its title
        $roomAd->delete();
        Sanctum::actingAs($vendorUser);
        $this->getJson('/api/dashboard/rooms/applications')
            ->assertOk()
            ->assertJsonPath('data.0.ad.title', 'غرفة اختبار الدفع والتاريخ الدقيق');
    }

    public function test_qa8_phase1_room_acceptance_without_contract_and_legacy_furnished_sync(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        [$vendorUser, $clientUser, , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();
        $vendorUser->update(['phone' => '01055551111']);
        $clientUser->update(['phone' => '01066662222']);

        // Confirm default Phase 1 state has electronic_contracts gated off (waitlist)
        $this->assertDatabaseHas('feature_flags', [
            'key' => 'electronic_contracts',
            'status' => 'waitlist',
        ]);

        // 1) Legacy ad row with finishing_type=furnished and is_furnished=0 exposes is_furnished=true publicly
        $legacyAdId = DB::table('ads')->insertGetId([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة قديمة مفروش بالكامل',
            'share_slug' => 'legacy-furnished-qa8',
            'description' => 'شقة مفروشة بالكامل لاختبار إظهار الصفة المتوافقة على صفحة التفاصيل.',
            'price' => 11000,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'finishing_type' => 'furnished',
            'is_furnished' => 0,
            'availability_status' => 'available',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/ads/{$legacyAdId}")
            ->assertOk()
            ->assertJsonPath('data.ad.is_furnished', true);

        // 2) Phase 1 room acceptance opens direct contact without issuing RentalContract or ContractPayment
        $roomAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة المرحلة الأولى للتواصل المباشر',
            'description' => 'غرفة هادئة للمعاينة المباشرة قبل التعاقد بدون أي خطوات دفع.',
            'price' => 3200,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'status' => 'active',
        ]);

        $roomListing = RoomListing::create([
            'ad_id' => $roomAd->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'monthly_rent' => 3200,
            'deposit_amount' => 1000,
            'min_stay_months' => 1,
            'gender_preference' => 'any',
            'is_active' => true,
        ]);

        Sanctum::actingAs($clientUser);
        $applyResp = $this->postJson("/api/rooms/{$roomListing->id}/apply", [
            'move_in_date' => now()->addDays(2)->toDateString(),
            'stay_months' => 3,
            'occupation' => 'محاسب',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
        ])->assertCreated();

        $appId = (int) $applyResp->json('data.id');

        // Before acceptance: host phone is hidden from applicant, and applicant phone is hidden from host
        $myBefore = $this->getJson('/api/rooms/applications/my')->assertOk();
        $this->assertNull($myBefore->json('data.0.room_listing.host.phone'));

        Sanctum::actingAs($vendorUser);
        $hostBefore = $this->getJson('/api/dashboard/rooms/applications')->assertOk();
        $this->assertNull($hostBefore->json('data.0.applicant.phone'));

        // Accept in Phase 1 -> accepted without contract/payments
        $acceptResp = $this->postJson("/api/dashboard/rooms/applications/{$appId}/accept")
            ->assertOk()
            ->assertJsonPath('data.application.status', 'accepted');

        $this->assertNull($acceptResp->json('data.contract'));
        $this->assertSame(0, DB::table('rental_contracts')->count());
        $this->assertSame(0, DB::table('contract_payments')->count());

        // After acceptance: host sees applicant phone and tenant sees host phone
        $hostAfter = $this->getJson('/api/dashboard/rooms/applications')->assertOk();
        $this->assertSame('01066662222', $hostAfter->json('data.0.applicant.phone'));

        Sanctum::actingAs($clientUser);
        $myAfter = $this->getJson('/api/rooms/applications/my')->assertOk();
        $this->assertSame('01055551111', $myAfter->json('data.0.room_listing.host.phone'));
    }

    public function test_qa9_phase2_contract_payment_guards_and_status_visibility(): void
    {
        Storage::fake('public');
        $this->seed(FeatureFlagSeeder::class);
        FeatureFlag::where('key', 'electronic_contracts')->firstOrFail()->update(['status' => 'live']);
        Cache::forget('feature_flag_electronic_contracts');
        Cache::forget('feature_flags_all');

        [$vendorUser, $clientUser, , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        Setting::set('vodafone_number', '01099887766', 'payment');
        Setting::set('instapay_number', 'qa9@instapay', 'payment');

        $roomAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة المرحلة الثانية لاختبار الدفع والعقد',
            'description' => 'غرفة مكيفة باشتراك عقد إلكتروني كامل ودفع موثق.',
            'price' => 3500,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'status' => 'active',
        ]);

        $roomListing = RoomListing::create([
            'ad_id' => $roomAd->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'monthly_rent' => 3500,
            'deposit_amount' => 0,
            'min_stay_months' => 1,
            'gender_preference' => 'any',
            'is_active' => true,
        ]);

        Sanctum::actingAs($clientUser);
        $appId = (int) $this->postJson("/api/rooms/{$roomListing->id}/apply", [
            'move_in_date' => now()->addDays(2)->toDateString(),
            'stay_months' => 3,
            'occupation' => 'مهندس',
            'smoker' => false,
            'has_pets' => false,
            'gender' => 'male',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($vendorUser);
        $acceptResp = $this->postJson("/api/dashboard/rooms/applications/{$appId}/accept")->assertOk();
        $contractId = (int) $acceptResp->json('data.contract.id');
        $this->assertGreaterThan(0, $contractId);

        // Tenant signs contract before paying -> must stay pending_payment, never active
        Sanctum::actingAs($clientUser);
        $this->postJson("/api/contracts/{$contractId}/sign")
            ->assertOk()
            ->assertJsonPath('data.status', ContractStatus::PendingPayment->value);

        // Complete cannot bypass unpaid payments
        $this->postJson("/api/contracts/{$contractId}/complete")
            ->assertStatus(422);

        // Contracts index exposes payment_channels + nested payments for tenant payment CTA
        $contractsResp = $this->getJson('/api/contracts')->assertOk();
        $contractsResp
            ->assertJsonPath('payment_channels.vodafone_cash', '01099887766')
            ->assertJsonPath('data.0.status', ContractStatus::PendingPayment->value);

        $firstPaymentId = (int) $contractsResp->json('data.0.payments.0.id');
        $this->assertGreaterThan(0, $firstPaymentId);

        // Tenant submits payment proof -> visible to vendor in dashboard/rooms/applications
        $this->post("/api/rooms/payments/{$firstPaymentId}/pay", [
            'method' => 'vodafone_cash',
            'reference' => '01012345678',
            'proof_image' => UploadedFile::fake()->image('receipt.png', 400, 600),
        ], ['Accept' => 'application/json'])->assertOk();

        Sanctum::actingAs($vendorUser);
        $this->getJson('/api/dashboard/rooms/applications')
            ->assertOk()
            ->assertJsonPath('data.0.contract.payments.0.transaction.status', 'pending');

        // Confirm all payments paid -> contract transitions to active and can now be completed
        $payments = ContractPayment::where('contract_id', $contractId)->get();
        foreach ($payments as $payment) {
            $this->postJson("/api/contract-payments/{$payment->id}/mark-paid")
                ->assertOk()
                ->assertJsonPath('data.status', ContractPaymentStatus::Paid->value);
        }

        $this->assertDatabaseHas('rental_contracts', [
            'id' => $contractId,
            'status' => ContractStatus::Active->value,
        ]);

        $this->getJson('/api/dashboard/rooms/applications')
            ->assertOk()
            ->assertJsonPath('data.0.contract.payments.0.status', ContractPaymentStatus::Paid->value);

        $this->postJson("/api/contracts/{$contractId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', ContractStatus::Completed->value);
    }

    public function test_qa10_fixes_contract_edit_admin_stats_b2b_counts_and_ad_delete(): void
    {
        $this->seed(RoleSeeder::class);
        [$vendorUser, $clientUser, $strangerUser, , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $admin = AdminUser::create([
            'name' => 'أدمن QA10',
            'email' => 'qa10-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        // 1) Filament EditRentalContract saves status change even with decimal amounts and soft-deleted ad
        $contractAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة بعقد منتهي الصلاحية',
            'description' => 'غرفة لاختبار تعديل حالة العقد من لوحة الأدمن بعد حذف الإعلان.',
            'price' => 3500.50,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'status' => 'active',
        ]);

        $contract = RentalContract::create([
            'contract_type' => ContractType::RoomShare->value,
            'ad_id' => $contractAd->id,
            'landlord_id' => $vendorUser->id,
            'tenant_id' => $clientUser->id,
            'billing_cycle' => 'monthly',
            'rent_amount' => 3500.50,
            'deposit_amount' => 1000.25,
            'platform_fee_amount' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => ContractStatus::Completed->value,
        ]);

        $contractAd->delete();

        Livewire::test(EditRentalContract::class, ['record' => $contract->getRouteKey()])
            ->set('data.status', ContractStatus::Active->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(ContractStatus::Active, $contract->fresh()->status);

        // 2) Editing an active ad back to pending invalidates StatsOverview admin_stats cache immediately
        $liveAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة نشطة للمراقبة',
            'description' => 'شقة نشطة لاختبار تحديث عداد انتظار المراجعة في الأدمن فوراً.',
            'price' => 9500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'status' => 'active',
        ]);

        // Warm StatsOverview cache when 0 pending ads exist
        Livewire::test(StatsOverview::class)
            ->assertSee('انتظار المراجعة: 0');

        Sanctum::actingAs($vendorUser);
        $this->putJson("/api/ads/{$liveAd->id}", [
            'title' => 'شقة معدلة بانتظار المراجعة',
        ])->assertOk();

        $this->actingAs($admin, 'admin');
        Livewire::test(StatsOverview::class)
            ->assertSee('انتظار المراجعة: 1');

        // 3) AdminHeaderNotifications separates pending B2B accounts from B2B housing requests
        CorporateAccount::create([
            'owner_user_id' => $vendorUser->id,
            'company_name' => 'شركة اختبار بانتظار التوثيق',
            'contact_person' => 'أحمد علي',
            'contact_phone' => '01012345678',
            'contact_email' => 'b2b-qa10@example.com',
            'status' => CorporateAccountStatus::PendingVerification->value,
        ]);

        Cache::flush();
        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('summaryCards', function (array $cards): bool {
                $byLabel = collect($cards)->keyBy('label');

                return ($byLabel->get('طلبات سكن الشركات B2B')['count'] ?? null) === 0
                    && ($byLabel->get('توثيق شركات B2B')['count'] ?? null) === 1
                    && str_contains((string) ($byLabel->get('توثيق شركات B2B')['url'] ?? ''), '/admin/corporate-accounts');
            });

        // 4) Ad delete succeeds for owner (200) and blocks non-owner (403)
        Sanctum::actingAs($strangerUser);
        $this->deleteJson("/api/ads/{$liveAd->id}")->assertStatus(403);

        Sanctum::actingAs($vendorUser);
        $this->deleteJson("/api/ads/{$liveAd->id}")->assertOk();
        $this->assertSoftDeleted('ads', ['id' => $liveAd->id]);
    }

    public function test_qa11_noop_ad_edit_keeps_active_and_real_edit_reverts_to_pending(): void
    {
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $activeAd = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'غرفة نشطة لاختبار الحفظ بدون تعديل',
            'description' => 'غرفة مفروشة بالكامل قريبة من الجامعة ومتاحة فوراً للمعاينة.',
            'price' => 3500.00,
            'price_unit' => 'monthly',
            'property_type' => 'room',
            'finishing_type' => 'furnished',
            'is_furnished' => true,
            'is_for_students' => false,
            'is_for_expats' => false,
            'is_b2b_ready' => false,
            'status' => 'active',
        ]);

        RoomListing::create([
            'ad_id' => $activeAd->id,
            'host_user_id' => $vendorUser->id,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'monthly_rent' => 3500.00,
            'gender_preference' => 'any',
            'utilities_included' => true,
            'is_active' => true,
        ]);

        // Submitting identical values (with numeric price 3500 vs DB 3500.00) must keep status=active
        Sanctum::actingAs($vendorUser);
        $this->putJson("/api/ads/{$activeAd->id}", [
            'title' => 'غرفة نشطة لاختبار الحفظ بدون تعديل',
            'description' => 'غرفة مفروشة بالكامل قريبة من الجامعة ومتاحة فوراً للمعاينة.',
            'price' => 3500,
            'price_unit' => 'monthly',
            'finishing_type' => 'furnished',
            'is_furnished' => true,
            'is_for_students' => false,
            'is_for_expats' => false,
            'is_b2b_ready' => false,
            'is_room_rental' => true,
            'room_type' => 'private_room',
            'bed_count' => 1,
            'gender_preference' => 'any',
            'utilities_included' => true,
        ])->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('message', 'تم حفظ الإعلان بدون تغييرات');

        $this->assertDatabaseHas('ads', ['id' => $activeAd->id, 'status' => 'active']);

        // Submitting an actual change (title / price) must revert status=pending for admin moderation
        $this->putJson("/api/ads/{$activeAd->id}", [
            'title' => 'غرفة بعد تعديل السعر',
            'price' => 3800,
        ])->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('message', 'تم التعديل وإعادة الإرسال للمراجعة');

        $this->assertDatabaseHas('ads', ['id' => $activeAd->id, 'status' => 'pending']);
    }

    public function test_qa12_featured_purchases_status_badge_and_report_reasons(): void
    {
        $this->seed(RoleSeeder::class);
        [$vendorUser, $clientUser, $strangerUser, , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'وحدة مميزة لاختبار حالة الشراء',
            'description' => 'وحدة مفروشة للإيجار بتمييز نشط وآخر منتهي لاختبار الجدول في الأدمن.',
            'price' => 14500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'status' => 'active',
        ]);

        // Active (future expires_at), expired (past expires_at), and permanent (null expires_at)
        $activePurchase = FeaturedPurchase::create([
            'ad_id' => $ad->id,
            'vendor_profile_id' => $vendor->id,
            'price' => 50,
            'duration' => 'weekly',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(6),
        ]);

        $expiredPurchase = FeaturedPurchase::create([
            'ad_id' => $ad->id,
            'vendor_profile_id' => $vendor->id,
            'price' => 50,
            'duration' => 'weekly',
            'starts_at' => now()->subDays(14),
            'expires_at' => now()->subDays(7),
        ]);

        $permanentPurchase = FeaturedPurchase::create([
            'ad_id' => $ad->id,
            'vendor_profile_id' => $vendor->id,
            'price' => 200,
            'duration' => 'monthly',
            'starts_at' => now()->subDays(2),
            'expires_at' => null,
        ]);

        $this->assertTrue($activePurchase->isActive());
        $this->assertFalse($expiredPurchase->isActive());
        $this->assertTrue($permanentPurchase->isActive());

        $admin = AdminUser::create([
            'name' => 'أدمن QA12',
            'email' => 'qa12-admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin, 'admin');

        Livewire::test(ListFeaturedPurchases::class)
            ->assertOk()
            ->assertSee('نشط')
            ->assertSee('منتهي');

        // Unified frontend report reasons accepted by StoreAdReportRequest
        Sanctum::actingAs($clientUser);
        $this->postJson("/api/ads/{$ad->id}/report", [
            'reason' => AdReportReason::WrongPrice->value,
            'details' => 'السعر المذكور في الإعلان لا يطابق السعر المطلوب عند الاتصال.',
        ])->assertCreated();

        Sanctum::actingAs($strangerUser);
        $this->postJson("/api/ads/{$ad->id}/report", [
            'reason' => AdReportReason::ScamSuspected->value,
            'details' => 'طلب تحويل عربون مسبق قبل معاينة الوحدة بدون أي أوراق.',
        ])->assertCreated();

        $this->assertDatabaseHas('ad_reports', [
            'ad_id' => $ad->id,
            'reporter_id' => $clientUser->id,
            'reason' => AdReportReason::WrongPrice->value,
        ]);
        $this->assertDatabaseHas('ad_reports', [
            'ad_id' => $ad->id,
            'reporter_id' => $strangerUser->id,
            'reason' => AdReportReason::ScamSuspected->value,
        ]);
    }

    public function test_qa14_crm_reply_ai_advisor_room_rent_arabic_validation_and_ad_renew(): void
    {
        Storage::fake('public');
        [$vendorUser, $clientUser, $strangerUser, , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        // 1) Arabic validation message when area_sqm=0 (no English fallback)
        Sanctum::actingAs($vendorUser);
        $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة لاختبار رسالة المساحة العربية',
            'description' => 'وصف تفصيلي لشقة مفروشة بالكامل قريبة من الخدمات والمواصلات.',
            'price' => 12000,
            'price_unit' => 'monthly',
            'area_sqm' => 0,
            'images' => [
                UploadedFile::fake()->image('a1.jpg', 600, 400),
                UploadedFile::fake()->image('a2.jpg', 600, 400),
                UploadedFile::fake()->image('a3.jpg', 600, 400),
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('errors.area_sqm.0', 'المساحة يجب أن تكون 1 متر مربع على الأقل');

        // 2) Independent room_monthly_rent on multi-room apartment
        $roomCreateResp = $this->post('/api/ads', [
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة 3 غرف متاحة أيضاً بسعر غرفة منفصل',
            'description' => 'وصف تفصيلي لشقة 3 غرف مفروشة يمكن استئجارها كاملة أو بالغرفة بسعر منفصل.',
            'price' => 12000,
            'price_unit' => 'monthly',
            'area_sqm' => 140,
            'is_room_rental' => true,
            'room_type' => 'private_room',
            'room_monthly_rent' => 2500,
            'bed_count' => 3,
            'gender_preference' => 'any',
            'utilities_included' => true,
            'images' => [
                UploadedFile::fake()->image('r1.jpg', 600, 400),
                UploadedFile::fake()->image('r2.jpg', 600, 400),
                UploadedFile::fake()->image('r3.jpg', 600, 400),
            ],
        ], ['Accept' => 'application/json'])->assertCreated();

        $createdAdId = (int) $roomCreateResp->json('data.ad.id');
        $this->assertDatabaseHas('room_listings', [
            'ad_id' => $createdAdId,
            'monthly_rent' => 2500,
            'bed_count' => 3,
        ]);

        // 3) Vendor AI advisor returns distinct answers for weakest ads & review timing questions
        Setting::set('ai_enabled', '0', 'ai');
        $chatService = app(ChatService::class);
        $weakestReply = (string) ($chatService->vendorAnalytics('ما هي أضعف إعلاناتي؟', $vendorUser->id)['reply'] ?? '');
        $timingReply = (string) ($chatService->vendorAnalytics('امتى إعلاني هيظهر في الموقع؟', $vendorUser->id)['reply'] ?? '');
        $this->assertNotSame($weakestReply, $timingReply);
        $this->assertStringContainsString('الأضعف', $weakestReply);
        $this->assertStringContainsString('متى يظهر الإعلان', $timingReply);

        // 4) CRM reply saves note, moves lead to contacted, and notifies seeker
        $ad = Ad::findOrFail($createdAdId);
        $ad->update(['status' => 'expired', 'expires_at' => now()->subDays(2)]);

        $lead = ContactLog::create([
            'ad_id' => $ad->id,
            'user_id' => $clientUser->id,
            'contact_type' => 'inquiry',
            'message' => 'هل الغرفة متاحة بداية الشهر؟',
            'lead_status' => 'new',
            'ip_address' => '127.0.0.1',
        ]);

        $this->postJson("/api/dashboard/crm/leads/{$lead->id}/reply", [
            'reply' => 'نعم متاحة ويمكن المعاينة غداً الساعة 5 مساءً.',
        ])->assertOk()
            ->assertJsonPath('data.lead_status', 'contacted');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $clientUser->id,
            'type' => 'inquiry_reply',
            'related_id' => $ad->id,
        ]);

        // 5) Ad renew restores expired ad to active and extends expires_at, blocks non-owner
        Sanctum::actingAs($strangerUser);
        $this->postJson("/api/ads/{$ad->id}/renew")->assertStatus(403);

        Sanctum::actingAs($vendorUser);
        $this->postJson("/api/ads/{$ad->id}/renew")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $ad->refresh();
        $this->assertSame('active', $ad->status);
        $this->assertTrue($ad->expires_at->isFuture());
        $this->assertGreaterThanOrEqual(85, now()->diffInDays($ad->expires_at));
    }

    public function test_qa15_ai_furnished_filter_service_prices_context_and_offtopic_guard(): void
    {
        [$vendorUser, , , , $area, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $smouhaArea = Area::create(['city_id' => $area->city_id, 'name' => 'سموحة']);

        // 1) Ad with finishing_type=furnished & is_furnished=0 is matched by is_furnished=true search
        DB::table('ads')->insert([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $smouhaArea->id,
            'title' => 'شقة مفروشة سموحة 9500',
            'description' => 'شقة مفروشة بالكامل في سموحة قريبة من جميع الخدمات والمواصلات.',
            'price' => 9500,
            'price_unit' => 'monthly',
            'property_type' => 'apartment',
            'finishing_type' => 'furnished',
            'is_furnished' => false,
            'availability_status' => 'available',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $repoResult = app(ChatRepository::class)->searchAdsByConstraints(
            ['سموحة'],
            ['is_furnished' => true, 'budget' => 10000],
            null,
            null,
            12
        );
        $this->assertTrue($repoResult['ads']->isNotEmpty());
        $this->assertTrue($repoResult['ads']->contains('title', 'شقة مفروشة سموحة 9500'));

        // 2) Off-topic coding query returns empty ads list (no unrelated apartment cards)
        Setting::set('ai_enabled', '0', 'ai');
        $offTopicRes = app(ChatService::class)->smartSearch('اكتبلي كود بايثون يقرأ ملف CSV', null, null);
        $this->assertCount(0, $offTopicRes['ads']);

        // 3) Gemini vendor analytics request uses maxOutputTokens >= 2048 and injects active ServicePrice amounts
        ServicePrice::create([
            'service_type' => 'feature_ad',
            'price' => 50,
            'duration_days' => 7,
            'is_active' => true,
        ]);

        Setting::set('ai_enabled', '1', 'ai');
        Setting::set('ai_provider', 'gemini', 'ai');
        Setting::set('gemini_api_key', 'test-gemini-key', 'ai');
        Setting::set('ai_max_tokens', '1000', 'ai');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'تمييز الإعلان لمدة 7 يوم بسعر 50 ج.م.']]],
                ]],
            ], 200),
        ]);

        $vendorReply = app(ChatService::class)->vendorAnalytics('أسعار التمييز بكام؟', $vendorUser->id);
        $this->assertFalse($vendorReply['fallback']);

        Http::assertSent(function ($request): bool {
            $body = $request->data();
            $maxOut = (int) ($body['generationConfig']['maxOutputTokens'] ?? 0);
            $sysText = (string) ($body['system_instruction']['parts'][0]['text'] ?? '');

            return $maxOut >= 4096 && str_contains($sysText, '50 ج.م');
        });
    }

    public function test_qa16_ai_gemini_parts_unification_card_suppression_smouha_and_cheapest_sorting(): void
    {
        [$vendorUser, , , , $maadiArea, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $alexCity = City::create(['name' => 'الأسكندرية', 'country' => 'EG']);
        $smouhaArea = Area::create(['city_id' => $alexCity->id, 'name' => 'سموحة']);

        DB::table('ads')->insert([
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $smouhaArea->id,
                'title' => 'شقة عائلية مفروشة في سموحة 17500',
                'description' => 'شقة كبيرة في سموحة بالأسكندرية قريبة من النادي.',
                'price' => 17500,
                'price_unit' => 'monthly',
                'property_type' => 'apartment',
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $smouhaArea->id,
                'title' => 'سكن مميز في سموحة 11000',
                'description' => 'وحدة مضافة بدون تحديد نوع العقار صراحة في النموذج.',
                'price' => 11000,
                'price_unit' => 'monthly',
                'property_type' => null,
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $smouhaArea->id,
                'title' => 'عرض قريب من نادي سموحة 9500',
                'description' => 'وحدة سكنية هادئة في سموحة بتشطيب حديث.',
                'price' => 9500,
                'price_unit' => 'monthly',
                'property_type' => null,
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $maadiArea->id,
                'title' => 'أرخص استوديو بالمعادي 3500',
                'description' => 'استوديو اقتصادي عملي جداً ومناسب للميزانيات الصغيرة.',
                'price' => 3500,
                'price_unit' => 'monthly',
                'property_type' => 'studio',
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        ServicePrice::create([
            'service_type' => 'feature_ad',
            'price' => 50,
            'duration_days' => 7,
            'is_active' => true,
        ]);

        Setting::set('ai_enabled', '1', 'ai');
        Setting::set('ai_provider', 'gemini', 'ai');
        Setting::set('gemini_api_key', 'test-gemini-key', 'ai');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [
                            ['text' => 'internal reasoning', 'thought' => true],
                            ['text' => 'أسعار تمييز الإعلان تبدأ من 50 ج.م '],
                            ['text' => 'بينما باقة تسويق الوحدة تبدأ من 499 ج.م.'],
                        ],
                    ],
                ]],
            ], 200),
        ]);

        $chatService = app(ChatService::class);

        // 1) Multi-part Gemini merge (ignores thought part) + unified pricing prompt + suppress cards on platform pricing query
        $pricingRes = $chatService->smartSearch('بكام تمييز الإعلان؟', null, null);
        $this->assertFalse($pricingRes['fallback']);
        $this->assertSame('أسعار تمييز الإعلان تبدأ من 50 ج.م بينما باقة تسويق الوحدة تبدأ من 499 ج.م.', $pricingRes['reply']);
        $this->assertCount(0, $pricingRes['ads']);

        Http::assertSent(function ($request): bool {
            $body = $request->data();
            $sysText = (string) ($body['system_instruction']['parts'][0]['text'] ?? '');

            return (int) ($body['generationConfig']['maxOutputTokens'] ?? 0) >= 4096
                && str_contains($sysText, '50 ج.م')
                && str_contains($sysText, '499 ج.م');
        });

        // 2) Policy & off-topic questions suppress unrelated ad cards
        $policyRes = $chatService->smartSearch('إيه سياسة الاسترجاع؟', null, null);
        $this->assertCount(0, $policyRes['ads']);

        $jokeRes = $chatService->smartSearch('احكيلي نكتة', null, null);
        $this->assertCount(0, $jokeRes['ads']);

        $politicsRes = $chatService->smartSearch('إيه رأيك في الوضع السياسي في مصر؟', null, null);
        $this->assertCount(0, $politicsRes['ads']);

        // 3) Smouha apartment search returns both typed apartment and untyped user-created units in Smouha
        $smouhaRes = $chatService->smartSearch('عايز شقة في سموحة', null, null);
        $smouhaTitles = collect($smouhaRes['ads'])->pluck('title')->all();
        $this->assertCount(3, $smouhaTitles);
        $this->assertContains('شقة عائلية مفروشة في سموحة 17500', $smouhaTitles);
        $this->assertContains('سكن مميز في سموحة 11000', $smouhaTitles);
        $this->assertContains('عرض قريب من نادي سموحة 9500', $smouhaTitles);

        // 4) Cheapest-unit query sorts lowest monthly price first without restricting to literal word "وحدة"
        $cheapestRes = $chatService->smartSearch('أرخص وحدة عندكم؟', null, null);
        $this->assertNotEmpty($cheapestRes['ads']);
        $firstAd = collect($cheapestRes['ads'])->first();
        $this->assertSame(3500.0, (float) $firstAd->price);
        $this->assertSame('أرخص استوديو بالمعادي 3500', $firstAd->title);
    }

    public function test_qa17_cheapest_query_with_arabic_question_word_and_boost_label(): void
    {
        [$vendorUser, , , , $maadiArea, $marketplace, $category, $vendor] = $this->seedVendorAndMarket();

        $alexCity = City::create(['name' => 'الأسكندرية', 'country' => 'EG']);
        $smouhaArea = Area::create(['city_id' => $alexCity->id, 'name' => 'سموحة']);

        DB::table('ads')->insert([
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $maadiArea->id,
                'title' => 'سكن مجهز بالدقي 9800',
                'description' => 'وحدة مفروشة ومكيفة بعناية وقريبة من المترو والجامعة.',
                'price' => 9800,
                'price_unit' => 'monthly',
                'property_type' => 'room',
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $vendorUser->id,
                'vendor_profile_id' => $vendor->id,
                'marketplace_id' => $marketplace->id,
                'category_id' => $category->id,
                'area_id' => $smouhaArea->id,
                'title' => 'غرفة طلاب سموحة 3500',
                'description' => 'غرفة عملية للطلبة في سموحة بدون وسطاء.',
                'price' => 3500,
                'price_unit' => 'monthly',
                'property_type' => 'room',
                'availability_status' => 'available',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Setting::set('ai_enabled', '1', 'ai');
        Setting::set('ai_provider', 'gemini', 'ai');
        Setting::set('gemini_api_key', 'test-gemini-key', 'ai');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'أرخص وحدة متاحة هي غرفة طلاب سموحة بسعر 3,500 ج.م / شهر.']],
                    ],
                ]],
            ], 200),
        ]);

        // Leading "إيه" must be treated as stop-word so it does NOT match "بعناية" in the 9800 ad
        $res = app(ChatService::class)->smartSearch('إيه أرخص وحدة عندكم؟', null, null);
        $this->assertNotEmpty($res['ads']);
        $firstAd = collect($res['ads'])->first();
        $this->assertSame(3500.0, (float) $firstAd->price);
        $this->assertSame('غرفة طلاب سموحة 3500', $firstAd->title);

        Http::assertSent(function ($request): bool {
            $body = $request->data();
            $sysText = (string) ($body['system_instruction']['parts'][0]['text'] ?? '');

            return str_contains($sysText, 'خدمات التمييز') && ! str_contains($sysText, 'خدمات التميز');
        });

        // Platform publishing requirements question returns no ad cards and includes checklist rules in prompt
        $rulesRes = app(ChatService::class)->smartSearch('إيه شروط نشر الإعلان؟', null, null);
        $this->assertCount(0, $rulesRes['ads']);

        Http::assertSent(function ($request): bool {
            $body = $request->data();
            $sysText = (string) ($body['system_instruction']['parts'][0]['text'] ?? '');

            return str_contains($sysText, 'شروط نشر الإعلان قبل القبول')
                && str_contains($sysText, '30 حرفاً على الأقل');
        });
    }
}
