<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VerificationType;
use App\Filament\Resources\Ads\Pages\CreateAd;
use App\Filament\Resources\Ads\Pages\EditAd;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\ContactLog;
use App\Models\Marketplace;
use App\Models\RoomListing;
use App\Models\Setting;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
}
