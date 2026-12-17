export function resolveNotificationRoute(item) {
    const targetUrl = item?.data?.target_url;
    if (typeof targetUrl === 'string' && targetUrl.startsWith('/') && !targetUrl.startsWith('//')) {
        return targetUrl;
    }

    const adId = item?.data?.ad_id || item?.related_id;

    switch (item?.type) {
        case 'availability_check':
        case 'ad_auto_hidden':
        case 'ad_approved':
        case 'ad_rejected':
            return '/dashboard?tab=ads';
        case 'new_contact':
            return '/dashboard?tab=crm';
        case 'new_review':
            return '/dashboard?tab=reviews';
        case 'weekly_digest':
            return '/dashboard';
        case 'verification_update':
            return '/dashboard?tab=verification';
        case 'subscription_expiring':
        case 'payment_confirmed':
        case 'payment_rejected':
            return '/dashboard?tab=plans';
        case 'b2b_invoice':
            return '/b2b';
        case 'room_application':
            return '/rooms';
        case 'contract_update':
        case 'review_request':
            return '/contracts';
        case 'property_match_alert':
            return '/matching';
        case 'inquiry_reply':
            return adId ? `/ads/${adId}` : '/notifications';
        case 'report_update':
            return adId ? `/ads/${adId}` : '/dashboard';
        default:
            return null;
    }
}
