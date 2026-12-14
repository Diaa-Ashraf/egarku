<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\CacheVersion;

class NotificationService
{
    /**
     * تحديث فوري لكاش إشعارات وجرس لوحة تحكم الأدمن (AdminHeaderNotifications).
     */
    public static function sendAdminNotification(
        string $title,
        string $body,
        string $type = 'info',
        ?string $url = null,
        ?string $actionLabel = 'عرض التفاصيل'
    ): void {
        CacheVersion::bump('admin_notifications');
    }

    /**
     * إشعار الأدمن بإعلان جديد بانتظار المراجعة
     */
    public static function notifyNewAdPending(string $adTitle, int $adId, string $publisherName): void
    {
        self::sendAdminNotification(
            title: 'إعلان جديد بانتظار المراجعة',
            body: "قام {$publisherName} بنشر إعلان جديد: \"{$adTitle}\"",
            type: 'warning',
            url: url("/admin/ads/{$adId}/edit"),
            actionLabel: 'مراجعة الإعلان'
        );
    }

    /**
     * إشعار الأدمن بعملية دفع واشتراك جديدة
     */
    public static function notifyNewPayment(string $vendorName, float $amount, string $method, int $transactionId): void
    {
        self::sendAdminNotification(
            title: "عملية دفع جديدة ({$amount} ج.م)",
            body: "قام {$vendorName} بطلب دفع عبر {$method}",
            type: 'success',
            url: url('/admin/transactions'),
            actionLabel: 'عرض المعاملات'
        );
    }

    /**
     * إشعار الأدمن بطلب توثيق جديد من معلن
     */
    public static function notifyNewVerificationRequest(string $vendorName, int $vendorProfileId): void
    {
        self::sendAdminNotification(
            title: 'طلب توثيق معلن جديد',
            body: "قام {$vendorName} بتقديم طلب لتوثيق حسابه التجاري",
            type: 'info',
            url: url("/admin/vendor-profiles/{$vendorProfileId}/edit"),
            actionLabel: 'فحص التوثيق'
        );
    }

    /**
     * إشعار الأدمن باستفسار أو طلب تواصل جديد
     */
    public static function notifyNewContactLog(string $adTitle, string $contactType): void
    {
        self::sendAdminNotification(
            title: 'تواصل جديد على إعلان',
            body: "تم تسجيل تواصل ({$contactType}) على إعلان \"{$adTitle}\"",
            type: 'info',
            url: url('/admin/contact-logs'),
            actionLabel: 'سجل التواصل'
        );
    }

    /**
     * إشعار الأدمن ببلاغ جديد على إعلان
     */
    public static function notifyNewAdReport(string $adTitle, int $adId, string $reasonLabel): void
    {
        self::sendAdminNotification(
            title: 'بلاغ جديد على إعلان',
            body: "ورد بلاغ ({$reasonLabel}) على الإعلان \"{$adTitle}\" (#{$adId})",
            type: 'warning',
            url: url('/admin/ad-reports'),
            actionLabel: 'مراجعة البلاغات'
        );
    }

    /**
     * إشعار الأدمن بتعليم إعلان تلقائياً لتجاوزه حد البلاغات
     */
    public static function notifyAdAutoFlagged(string $adTitle, int $adId, int $reportsCount): void
    {
        self::sendAdminNotification(
            title: 'تعليق تلقائي لإعلان بسبب البلاغات',
            body: "تلقى الإعلان \"{$adTitle}\" (#{$adId}) عدد {$reportsCount} بلاغات وتم تعليقه للمراجعة",
            type: 'danger',
            url: url('/admin/ad-reports'),
            actionLabel: 'فحص البلاغات'
        );
    }

    /**
     * إشعار الأدمن بطلب باقة تسويق وحدة فاضية جديد
     */
    public static function notifyNewMarketingOrder(string $orderNumber, string $adTitle, float $amount): void
    {
        self::sendAdminNotification(
            title: 'طلب باقة تسويق وحدة جديد',
            body: "طلب رقم {$orderNumber} على الإعلان \"{$adTitle}\" بقيمة {$amount} ج.م",
            type: 'info',
            url: url('/admin/marketing-package-orders'),
            actionLabel: 'متابعة الطلب'
        );
    }
}
