<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\ContactLog;
use App\Models\Marketplace;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrmLeadsTest extends TestCase
{
    use RefreshDatabase;

    private function createVendorWithLead(): array
    {
        $vendorUser = User::factory()->create();
        $clientUser = User::factory()->create(['name' => 'عميل مهتم', 'phone' => '01055556666']);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'التجمع الخامس']);
        $marketplace = Marketplace::create(['name' => 'سوق العقارات', 'slug' => 'real-estate', 'is_active' => true]);
        $category = Category::create([
            'marketplace_id' => $marketplace->id,
            'name' => 'شقق سكنية',
            'slug' => 'apartments',
        ]);

        $vendor = VendorProfile::create([
            'user_id' => $vendorUser->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'مكتب التجمع العقاري',
            'advertiser_role' => 'broker',
        ]);

        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة للإيجار في التجمع',
            'description' => 'شقة مميزة',
            'price' => 18000,
            'price_unit' => 'monthly',
            'status' => 'active',
            'availability_status' => 'available',
        ]);

        $lead = ContactLog::create([
            'ad_id' => $ad->id,
            'user_id' => $clientUser->id,
            'contact_type' => 'inquiry',
            'message' => 'هل الشقة متاحة للمعاينة؟',
            'wants_whatsapp_reply' => true,
            'ip_address' => '127.0.0.1',
            'lead_status' => 'new',
        ]);

        return [$vendorUser, $clientUser, $ad, $lead];
    }

    public function test_vendor_can_list_filter_and_update_crm_leads(): void
    {
        [$vendorUser, , $ad, $lead] = $this->createVendorWithLead();
        Sanctum::actingAs($vendorUser);

        $this->getJson('/api/dashboard/crm/leads')
            ->assertOk()
            ->assertJsonPath('data.summary.all', 1)
            ->assertJsonPath('data.summary.new', 1)
            ->assertJsonPath('data.items.0.id', $lead->id)
            ->assertJsonPath('data.items.0.user_name', 'عميل مهتم')
            ->assertJsonPath('data.items.0.ad_id', $ad->id);

        $this->patchJson("/api/dashboard/crm/leads/{$lead->id}", [
            'lead_status' => 'viewing_scheduled',
            'vendor_notes' => 'تم الاتفاق على المعاينة يوم الخميس',
            'next_follow_up_at' => '2026-12-01 14:00:00',
        ])
            ->assertOk()
            ->assertJsonPath('data.lead_status', 'viewing_scheduled')
            ->assertJsonPath('data.vendor_notes', 'تم الاتفاق على المعاينة يوم الخميس');

        $this->getJson('/api/dashboard/crm/leads?status=viewing_scheduled')
            ->assertOk()
            ->assertJsonPath('data.summary.viewing_scheduled', 1)
            ->assertJsonCount(1, 'data.items');
    }

    public function test_other_user_cannot_update_another_vendors_crm_lead(): void
    {
        [, $otherUser, , $lead] = $this->createVendorWithLead();
        Sanctum::actingAs($otherUser);

        $this->patchJson("/api/dashboard/crm/leads/{$lead->id}", [
            'lead_status' => 'closed_won',
        ])->assertNotFound();
    }
}
