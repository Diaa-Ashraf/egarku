<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\AdReportStatus;
use App\Enums\CorporateAccountStatus;
use App\Enums\CorporateRequestStatus;
use App\Enums\MarketingOrderStatus;
use App\Enums\VerificationStatus;
use App\Models\Ad;
use App\Models\AdminUser;
use App\Models\AdReport;
use App\Models\ContactLog;
use App\Models\CorporateAccount;
use App\Models\CorporateHousingRequest;
use App\Models\MarketingPackageOrder;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\VerificationRequest;
use App\Support\CacheVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

class AdminHeaderNotifications extends Component
{
    public function markAllAsRead(): void
    {
        $admin = auth('admin')->user();
        if (! $admin?->can('notifications.manage')) {
            return;
        }

        Notification::query()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        CacheVersion::bump('admin_notifications');
    }

    public function openNotification(int $notificationId): RedirectResponse|Redirector
    {
        $admin = auth('admin')->user();
        if (! $admin?->can('notifications.manage')) {
            return redirect()->to('/admin');
        }

        $notification = Notification::query()
            ->select(['id', 'type', 'data', 'related_id', 'related_type', 'is_read', 'read_at'])
            ->find($notificationId);

        if ($notification) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
            CacheVersion::bump('admin_notifications');

            return redirect()->to($this->authorizeTargetUrl($notification, $admin));
        }

        return redirect()->to('/admin/notifications');
    }

    public function render(): View
    {
        $payload = CacheVersion::remember('admin_notifications', 'header_feed', [], 30, static function (): array {
            return [
                'counts' => [
                    'unread_notifications' => Notification::query()->where('is_read', false)->count(),
                    'pending_ads' => Ad::query()->where('status', 'pending')->count(),
                    'pending_payments' => Transaction::query()->where('status', 'pending')->count(),
                    'pending_reports' => AdReport::query()
                        ->whereIn('status', [AdReportStatus::Pending->value, AdReportStatus::UnderReview->value])
                        ->count(),
                    'pending_verifications' => VerificationRequest::query()
                        ->where('status', VerificationStatus::Pending->value)
                        ->count(),
                    'pending_marketing' => MarketingPackageOrder::query()
                        ->whereIn('status', [MarketingOrderStatus::Paid->value, MarketingOrderStatus::Onboarding->value])
                        ->count(),
                    'pending_b2b_requests' => CorporateHousingRequest::query()
                        ->whereIn('status', [CorporateRequestStatus::Submitted->value, CorporateRequestStatus::Quoting->value])
                        ->count(),
                    'pending_b2b_accounts' => CorporateAccount::query()
                        ->where('status', CorporateAccountStatus::PendingVerification->value)
                        ->count(),
                    'recent_contacts' => ContactLog::query()->where('created_at', '>=', now()->subDay())->count(),
                ],
                'latest_notifications' => Notification::query()
                    ->with('user:id,name')
                    ->select(['id', 'user_id', 'type', 'title', 'body', 'is_read', 'created_at'])
                    ->latest()
                    ->take(6)
                    ->get(),
            ];
        });

        $counts = $payload['counts'];
        $admin = auth('admin')->user();
        $canManageNotifications = (bool) ($admin && $admin->can('notifications.manage'));

        $cardDefinitions = [
            [
                'permission' => 'ads.view',
                'label' => 'إعلانات معلقة',
                'url' => url('/admin/ads'),
                'count' => (int) $counts['pending_ads'],
                'accent' => '#E68A2E',
            ],
            [
                'permission' => 'payments.view',
                'label' => 'مدفوعات معلقة',
                'url' => url('/admin/transactions'),
                'count' => (int) $counts['pending_payments'],
                'accent' => '#10b981',
            ],
            [
                'permission' => 'reports.manage',
                'label' => 'بلاغات الإعلانات',
                'url' => url('/admin/ad-reports'),
                'count' => (int) $counts['pending_reports'],
                'accent' => '#ef4444',
            ],
            [
                'permission' => 'verifications.manage',
                'label' => 'طلبات التوثيق',
                'url' => url('/admin/verification-requests'),
                'count' => (int) $counts['pending_verifications'],
                'accent' => '#E68A2E',
            ],
            [
                'permission' => 'marketing_orders.manage',
                'label' => 'تسويق الوحدات',
                'url' => url('/admin/marketing-package-orders'),
                'count' => (int) $counts['pending_marketing'],
                'accent' => '#10b981',
            ],
            [
                'permission' => 'b2b.manage',
                'label' => 'طلبات سكن الشركات B2B',
                'url' => url('/admin/corporate-housing-requests'),
                'count' => (int) $counts['pending_b2b_requests'],
                'accent' => '#E68A2E',
            ],
            [
                'permission' => 'b2b.manage',
                'label' => 'توثيق شركات B2B',
                'url' => url('/admin/corporate-accounts'),
                'count' => (int) $counts['pending_b2b_accounts'],
                'accent' => '#19326A',
            ],
            [
                'permission' => 'contact_logs.view',
                'label' => 'تواصل آخر 24 ساعة',
                'url' => url('/admin/contact-logs'),
                'count' => (int) $counts['recent_contacts'],
                'accent' => '#D4D4D8',
            ],
        ];

        $summaryCards = [];
        $summaryTotal = 0;

        foreach ($cardDefinitions as $card) {
            if ($admin && $admin->can($card['permission'])) {
                $summaryCards[] = $card;
                $summaryTotal += $card['count'];
            }
        }

        $unreadCount = $canManageNotifications ? (int) $counts['unread_notifications'] : 0;
        $totalBadge = $unreadCount + $summaryTotal;
        $latestNotifications = $canManageNotifications ? $payload['latest_notifications'] : collect();

        return view('livewire.admin-header-notifications', [
            'totalBadge' => $totalBadge,
            'unreadCount' => $unreadCount,
            'canManageNotifications' => $canManageNotifications,
            'summaryCards' => $summaryCards,
            'latestNotifications' => $latestNotifications,
        ]);
    }

    private function authorizeTargetUrl(Notification $notification, AdminUser $admin): string
    {
        $requiredPermission = match ($notification->type) {
            'ad_approved', 'ad_rejected', 'pending_ad', 'new_ad', 'availability_check', 'ad_auto_hidden' => 'ads.view',
            'payment_confirmed', 'payment_rejected', 'pending_payment', 'new_transaction' => 'payments.view',
            'vendor_approved', 'vendor_rejected', 'new_vendor' => 'vendors.view',
            'new_contact', 'contact_log' => 'contact_logs.view',
            'user_registered' => 'users.view',
            'verification_update' => 'verifications.manage',
            'report_update' => 'reports.manage',
            'b2b_invoice' => 'b2b.manage',
            'room_application' => 'rooms.manage',
            'contract_update', 'review_request' => 'contracts.manage',
            'new_review' => 'reviews.view',
            'weekly_digest' => 'analytics.view',
            default => 'notifications.manage',
        };

        if ($admin->can($requiredPermission)) {
            return $notification->target_url;
        }

        return url('/admin/notifications');
    }
}
