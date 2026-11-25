<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\City;
use App\Models\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthRegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);
    }

    public function test_individual_user_can_register_with_city_and_expat_preference(): void
    {
        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'أحمد محمود',
            'phone' => '01012345678',
            'email' => 'ahmed@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_vendor' => false,
            'is_expat' => true,
            'city_id' => $city->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.account_type', 'user')
            ->assertJsonPath('data.user.is_expat', true)
            ->assertJsonPath('data.user.city_id', $city->id)
            ->assertJsonPath('data.user.vendor_profile', null)
            ->assertJsonPath('data.user.roles.0', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'ahmed@example.com',
            'city_id' => $city->id,
            'is_expat' => 1,
        ]);
        $this->assertDatabaseCount('vendor_profiles', 0);
    }

    public function test_vendor_can_register_with_marketplace_and_advertiser_role(): void
    {
        $marketplace = Marketplace::create(['name' => 'سوق العقارات', 'slug' => 'real-estate', 'is_active' => true]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'شركة النخبة العقارية',
            'phone' => '01098765432',
            'email' => 'nokhba@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_vendor' => true,
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'company',
            'advertiser_role' => 'broker',
            'display_name' => 'مكتب النخبة للتسويق العقاري',
            'company_name' => 'النخبة للتطوير',
            'whatsapp' => '01098765432',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.account_type', 'vendor')
            ->assertJsonPath('data.user.roles.0', 'vendor')
            ->assertJsonPath('data.user.vendor_profile.marketplace_id', $marketplace->id)
            ->assertJsonPath('data.user.vendor_profile.vendor_type', 'company')
            ->assertJsonPath('data.user.vendor_profile.advertiser_role', 'broker')
            ->assertJsonPath('data.user.vendor_profile.display_name', 'مكتب النخبة للتسويق العقاري');

        $this->assertDatabaseHas('vendor_profiles', [
            'marketplace_id' => $marketplace->id,
            'vendor_type' => 'company',
            'advertiser_role' => 'broker',
            'display_name' => 'مكتب النخبة للتسويق العقاري',
        ]);
    }

    public function test_vendor_registration_validates_required_marketplace_and_role_in_arabic(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'معلن ناقص البيانات',
            'phone' => '01122334455',
            'email' => 'incomplete@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_vendor' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['marketplace_id', 'vendor_type', 'advertiser_role', 'display_name'])
            ->assertJsonPath('errors.marketplace_id.0', 'يجب اختيار السوق')
            ->assertJsonPath('errors.vendor_type.0', 'يجب اختيار نوع المعلن')
            ->assertJsonPath('errors.advertiser_role.0', 'يجب اختيار صفة المعلن')
            ->assertJsonPath('errors.display_name.0', 'الاسم التجاري مطلوب');
    }
}
