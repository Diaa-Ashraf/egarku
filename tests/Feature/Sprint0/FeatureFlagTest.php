<?php

declare(strict_types=1);

namespace Tests\Feature\Sprint0;

use App\Enums\FeatureFlagStatus;
use App\Models\Area;
use App\Models\City;
use App\Models\FeatureFlag;
use App\Models\FeatureWaitlist;
use App\Models\User;
use Database\Seeders\FeatureFlagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_features_endpoint_returns_all_seeded_phase_flags(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        $response = $this->getJson('/api/config/features');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(12, 'data');

        $data = $response->json('data');

        $phase1Keys = ['room_rental', 'credit_score', 'smart_matching', 'single_player_mode', 'vacant_marketing'];
        $phase2Keys = ['b2b_housing', 'electronic_contracts', 'guaranteed_rent', 'lease_transfer', 'rent_in_7_days', 'deposit_escrow', 'managed_furnished'];

        foreach ($phase1Keys as $key) {
            $this->assertSame(1, $data[$key]['phase']);
            $this->assertSame(FeatureFlagStatus::Live->value, $data[$key]['status']);
        }

        $this->assertSame(0, $data['room_rental']['config']['platform_fee_pct']);

        foreach ($phase2Keys as $key) {
            $this->assertSame(2, $data[$key]['phase']);
            $this->assertSame(FeatureFlagStatus::Waitlist->value, $data[$key]['status']);
        }
    }

    public function test_waitlist_validates_arabic_messages_and_deduplicates_by_phone_and_feature(): void
    {
        $this->seed(FeatureFlagSeeder::class);
        $city = City::create(['name' => 'القاهرة', 'country' => 'EG', 'is_expat_city' => false]);

        $invalidResponse = $this->postJson('/api/waitlist', [
            'feature_key' => 'non_existent_feature',
            'role_type' => 'invalid_role',
        ]);

        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['feature_key', 'name', 'phone', 'role_type']);

        $errors = $invalidResponse->json('errors');
        $this->assertSame('الميزة المختارة غير موجودة', $errors['feature_key'][0]);
        $this->assertSame('الاسم مطلوب', $errors['name'][0]);
        $this->assertSame('رقم الهاتف مطلوب', $errors['phone'][0]);
        $this->assertSame('صفة المستخدم يجب أن تكون مالك أو مستأجر أو شركة', $errors['role_type'][0]);

        $firstResponse = $this->postJson('/api/waitlist', [
            'feature_key' => 'guaranteed_rent',
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
            'email' => 'ahmed@example.com',
            'city_id' => $city->id,
            'role_type' => 'landlord',
            'notes' => 'عندي شقة في التجمع الخامس',
        ]);

        $firstResponse->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل اهتمامك في قائمة الانتظار بنجاح');

        $user = User::create([
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
            'email' => 'ahmed@example.com',
            'password' => Hash::make('password123'),
        ]);
        Sanctum::actingAs($user);

        $secondResponse = $this->postJson('/api/waitlist', [
            'feature_key' => 'guaranteed_rent',
            'name' => 'أحمد محمود المحدّث',
            'phone' => '01012345678',
            'city_id' => $city->id,
            'role_type' => 'landlord',
            'notes' => 'تحديث الملاحظة',
        ]);

        $secondResponse->assertStatus(201);
        $this->assertSame(1, FeatureWaitlist::where('feature_key', 'guaranteed_rent')->where('phone', '01012345678')->count());
        $entry = FeatureWaitlist::first();
        $this->assertSame('أحمد محمود المحدّث', $entry->name);
        $this->assertSame($user->id, $entry->user_id);
    }

    public function test_feature_middleware_enforces_waitlist_off_pilot_and_live_modes(): void
    {
        $this->seed(FeatureFlagSeeder::class);

        $cairo = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $giza = City::create(['name' => 'الجيزة', 'country' => 'EG']);
        $tagamoa = Area::create(['city_id' => $cairo->id, 'name' => 'التجمع الخامس']);
        $dokki = Area::create(['city_id' => $giza->id, 'name' => 'الدقي']);

        Route::middleware('api')->prefix('api')->group(function (): void {
            Route::get('/_test/guaranteed-rent', fn () => response()->json(['ok' => true]))
                ->middleware('feature:guaranteed_rent');
            Route::get('/_test/managed-furnished', fn () => response()->json(['ok' => true]))
                ->middleware('feature:managed_furnished');
        });

        // 1. Waitlist blocks with 403
        $this->getJson('/api/_test/guaranteed-rent')
            ->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('errors.feature_key', 'guaranteed_rent')
            ->assertJsonPath('errors.feature_status', FeatureFlagStatus::Waitlist->value)
            ->assertJsonPath('message', 'هذه الميزة قريباً في إيجاركو — يمكنك التسجيل في قائمة الانتظار');

        // 2. Off blocks with 403
        $guaranteedFlag = FeatureFlag::where('key', 'guaranteed_rent')->firstOrFail();
        $guaranteedFlag->update(['status' => FeatureFlagStatus::Off]);

        $this->getJson('/api/_test/guaranteed-rent')
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_status', FeatureFlagStatus::Off->value)
            ->assertJsonPath('message', 'هذه الميزة غير مفعّلة حالياً');

        // 3. Pilot restricts by city_id / area_id
        $managedFlag = FeatureFlag::where('key', 'managed_furnished')->firstOrFail();
        $managedFlag->update([
            'status' => FeatureFlagStatus::Pilot,
            'allowed_city_ids' => [$cairo->id],
            'allowed_area_ids' => [$tagamoa->id],
        ]);

        // Outside pilot
        $this->getJson("/api/_test/managed-furnished?city_id={$giza->id}&area_id={$dokki->id}")
            ->assertStatus(403)
            ->assertJsonPath('errors.feature_status', FeatureFlagStatus::Pilot->value)
            ->assertJsonPath('message', 'هذه الميزة متاحة حالياً في مناطق تجريبية محددة فقط');

        // Inside pilot by city_id
        $this->getJson("/api/_test/managed-furnished?city_id={$cairo->id}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        // Inside pilot by area_id
        $this->getJson("/api/_test/managed-furnished?area_id={$tagamoa->id}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        // 4. Switching to Live immediately flushes cache and allows access
        $guaranteedFlag->update(['status' => FeatureFlagStatus::Live]);

        $this->getJson('/api/_test/guaranteed-rent')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertNotNull($guaranteedFlag->fresh()->activated_at);
    }
}
