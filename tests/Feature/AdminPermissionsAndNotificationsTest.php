<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Filament\Resources\AdReports\AdReportResource;
use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\ContactLogs\ContactLogResource;
use App\Filament\Resources\CorporateAccounts\CorporateAccountResource;
use App\Filament\Resources\HandoverReports\HandoverReportResource;
use App\Filament\Resources\Marketplaces\MarketplaceResource;
use App\Filament\Resources\Notifications\NotificationResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\UsageEvents\UsageEventResource;
use App\Filament\Resources\VerificationRequests\VerificationRequestResource;
use App\Livewire\AdminHeaderNotifications;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\AdReport;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\Notification;
use App\Models\RentalContract;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VendorProfile;
use App\Services\NotificationService;
use App\Services\VendorReviewService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPermissionsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_seeder_assigns_super_admin_and_gates_filament_resources_correctly(): void
    {
        $firstAdmin = AdminUser::create([
            'name' => 'أدمن رئيسي',
            'email' => 'owner@custom-ejarku.com',
            'password' => Hash::make('secret123'),
        ]);

        $moderatorAdmin = AdminUser::create([
            'name' => 'مشرف محتوى',
            'email' => 'moderator@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);

        $supportAdmin = AdminUser::create([
            'name' => 'موظف دعم',
            'email' => 'support@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->seed(RoleSeeder::class);

        $firstAdmin->refresh();
        $moderatorAdmin->assignRole('moderator');
        $supportAdmin->assignRole('support');

        $this->assertTrue($firstAdmin->hasRole('super_admin'));
        $this->assertTrue($firstAdmin->can('analytics.view'));
        $this->assertTrue($moderatorAdmin->can('analytics.view'));
        $this->assertFalse($moderatorAdmin->can('notifications.manage'));

        // Super Admin sees all resources including trust/analytics/B2B resources
        $this->actingAs($firstAdmin, 'admin');
        $this->assertTrue(UsageEventResource::canAccess());
        $this->assertTrue(AdReportResource::canAccess());
        $this->assertTrue(VerificationRequestResource::canAccess());
        $this->assertTrue(CorporateAccountResource::canAccess());
        $this->assertTrue(HandoverReportResource::canAccess());
        $this->assertTrue(BannerResource::canAccess());
        $this->assertTrue(MarketplaceResource::canAccess());

        // Moderator sees analytics & reports, but not notifications.manage
        $this->actingAs($moderatorAdmin, 'admin');
        $this->assertTrue(UsageEventResource::canAccess());
        $this->assertTrue(AdReportResource::canAccess());
        $this->assertTrue(HandoverReportResource::canAccess());
        $this->assertFalse(NotificationResource::canAccess());

        // Support sees only permitted support views and is blocked from restricted ones
        $this->actingAs($supportAdmin, 'admin');
        $this->assertFalse(UsageEventResource::canAccess());
        $this->assertFalse(BannerResource::canAccess());
        $this->assertFalse(MarketplaceResource::canAccess());
        $this->assertFalse(CorporateAccountResource::canAccess());
        $this->assertTrue(HandoverReportResource::canAccess());
        $this->assertTrue(ContactLogResource::canAccess());
        $this->assertTrue(ReviewResource::canAccess());
        $this->assertTrue(NotificationResource::canAccess());

        // Admin user without inspections.manage cannot access HandoverReportResource
        $noPermAdmin = AdminUser::create([
            'name' => 'مراقب محدود',
            'email' => 'noperm@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->actingAs($noPermAdmin, 'admin');
        $this->assertFalse(HandoverReportResource::canAccess());
    }

    public function test_vendor_review_notification_admin_header_gating_and_target_urls_work(): void
    {
        $this->seed(RoleSeeder::class);

        $superAdmin = AdminUser::create([
            'name' => 'سوبر أدمن',
            'email' => 'admin@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $superAdmin->assignRole('super_admin');

        $moderatorAdmin = AdminUser::create([
            'name' => 'مشرف',
            'email' => 'mod-notif@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $moderatorAdmin->assignRole('moderator');

        $supportAdmin = AdminUser::create([
            'name' => 'دعم فني',
            'email' => 'sup-notif@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $supportAdmin->assignRole('support');

        $vendorUser = User::create([
            'name' => 'معلن موثق',
            'email' => 'vendor-notif@example.com',
            'phone' => '01011112222',
            'password' => Hash::make('password123'),
        ]);
        $clientUser = User::create([
            'name' => 'عميل متعاقد',
            'email' => 'client-notif@example.com',
            'phone' => '01033334444',
            'password' => Hash::make('password123'),
        ]);

        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'الزمالك']);
        $marketplace = Marketplace::create([
            'name' => 'عقارات',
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
            'user_id' => $vendorUser->id,
            'marketplace_id' => $marketplace->id,
            'display_name' => 'شركة الزمالك',
        ]);
        $ad = Ad::create([
            'user_id' => $vendorUser->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $marketplace->id,
            'category_id' => $category->id,
            'area_id' => $area->id,
            'title' => 'شقة في الزمالك',
            'description' => 'وصف تفصيلي كامل لشقة مطلة على النيل مباشرة ومتاحة للمعاينة.',
            'price' => 25000,
            'status' => 'active',
        ]);

        RentalContract::create([
            'contract_number' => 'CNT-NOTIF-1',
            'ad_id' => $ad->id,
            'landlord_id' => $vendorUser->id,
            'tenant_id' => $clientUser->id,
            'rent_amount' => 25000,
            'deposit_amount' => 25000,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'status' => ContractStatus::Active->value,
        ]);

        AdReport::create([
            'ad_id' => $ad->id,
            'reporter_id' => $clientUser->id,
            'reason' => 'wrong_price',
            'details' => 'بلاغ تجريبي للتأكد من ظهوره في جرس الأدمن.',
            'status' => 'pending',
        ]);

        app(VendorReviewService::class)->storeVerifiedReview($vendor->id, $clientUser->id, [
            'rating' => 5,
            'comment' => 'تعامل ممتاز وسرعة في توقيع العقد.',
            'ad_id' => $ad->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $vendorUser->id,
            'type' => UserNotification::TYPE_NEW_REVIEW,
        ]);

        // Test JSON-string data & strict ID separation on target_url (no TypeError, no cross-ID leakage)
        $paymentWithJsonString = Notification::create([
            'user_id' => $vendorUser->id,
            'type' => 'payment_confirmed',
            'title' => 'تأكيد دفع',
            'body' => 'تم تأكيد الدفع.',
            'data' => json_encode(['ad_id' => $ad->id], JSON_THROW_ON_ERROR),
        ]);
        $this->assertSame(url('/admin/transactions'), $paymentWithJsonString->target_url);

        $b2bNotif = Notification::create([
            'user_id' => $vendorUser->id,
            'type' => 'b2b_invoice',
            'title' => 'فاتورة B2B',
            'body' => 'صدرت فاتورة جديدة.',
        ]);
        $this->assertSame(url('/admin/corporate-invoices'), $b2bNotif->target_url);

        // Super admin sees full cards + notifications feed
        $this->actingAs($superAdmin, 'admin');
        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('canManageNotifications', true)
            ->assertViewHas('unreadCount', 3)
            ->assertSee('بلاغات الإعلانات')
            ->assertSee('طلبات التوثيق')
            ->assertSee('طلبات سكن الشركات B2B')
            ->assertSee('توثيق شركات B2B')
            ->assertSee('تقييم موثّق جديد لحسابك');

        // Moderator lacks notifications.manage: unreadCount & notification feed hidden (badge excludes unread notifications)
        $this->actingAs($moderatorAdmin, 'admin');
        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('canManageNotifications', false)
            ->assertViewHas('unreadCount', 0)
            ->assertViewHas('totalBadge', 1)
            ->assertSee('بلاغات الإعلانات')
            ->assertDontSee('تقييم موثّق جديد لحسابك')
            ->assertDontSee('عرض كل الإشعارات');

        // Support has notifications.manage but lacks b2b.manage -> opening b2b_invoice safely falls back to /admin/notifications
        $this->actingAs($supportAdmin, 'admin');
        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('canManageNotifications', true)
            ->assertViewHas('unreadCount', 3)
            ->assertViewHas('totalBadge', 3)
            ->assertDontSee('طلبات سكن الشركات B2B')
            ->assertDontSee('توثيق شركات B2B')
            ->call('openNotification', $b2bNotif->id)
            ->assertRedirect('/admin/notifications')
            ->call('markAllAsRead')
            ->assertViewHas('unreadCount', 0);
    }

    public function test_admin_notification_service_refreshes_admin_header_pending_counts_without_errors(): void
    {
        $this->seed(RoleSeeder::class);

        $superAdmin = AdminUser::create([
            'name' => 'سوبر أدمن',
            'email' => 'admin-refresh@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin, 'admin');

        // Prime cache with 0 pending items
        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('totalBadge', 0);

        $user = User::create([
            'name' => 'أحمد المعلن',
            'phone' => '01066667788',
            'email' => 'vendor-pending@ejarku.com',
            'password' => Hash::make('secret123'),
        ]);
        $mp = Marketplace::create(['name' => 'عقارات', 'slug' => 're-notif']);
        $cat = Category::create(['marketplace_id' => $mp->id, 'name' => 'شقق', 'slug' => 'apt-notif']);
        $vendor = VendorProfile::create([
            'user_id' => $user->id,
            'marketplace_id' => $mp->id,
            'display_name' => 'أحمد المعلن',
        ]);
        $city = City::create(['name' => 'القاهرة', 'country' => 'EG']);
        $area = Area::create(['city_id' => $city->id, 'name' => 'المعادي']);

        $ad = Ad::create([
            'user_id' => $user->id,
            'vendor_profile_id' => $vendor->id,
            'marketplace_id' => $mp->id,
            'category_id' => $cat->id,
            'area_id' => $area->id,
            'title' => 'إعلان منتظر مراجعة',
            'description' => 'وصف تفصيلي للإعلان المنتظر للمراجعة الفورية.',
            'price' => 5000,
            'status' => 'pending',
        ]);

        // Notify via NotificationService -> bumps admin_notifications cache cleanly without errors
        NotificationService::notifyNewAdPending((string) $ad->title, (int) $ad->id, 'أحمد المعلن');
        NotificationService::notifyNewPayment('أحمد المعلن', 299.0, 'instapay', 1);

        Livewire::test(AdminHeaderNotifications::class)
            ->assertViewHas('totalBadge', 1)
            ->assertSee('إعلانات معلقة');
    }
}
