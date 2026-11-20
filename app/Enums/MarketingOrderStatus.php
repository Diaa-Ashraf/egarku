<?php

declare(strict_types=1);

namespace App\Enums;

enum MarketingOrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Onboarding = 'onboarding';
    case MarketingActive = 'marketing_active';
    case ViewingsInProgress = 'viewings_in_progress';
    case Leased = 'leased';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'بانتظار الدفع',
            self::Paid => 'تم الدفع',
            self::Onboarding => 'تجهيز وتصوير',
            self::MarketingActive => 'التسويق جارٍ',
            self::ViewingsInProgress => 'جولات المعاينة',
            self::Leased => 'تم التأجير',
            self::Cancelled => 'ملغي',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Paid => 'info',
            self::Onboarding => 'info',
            self::MarketingActive => 'primary',
            self::ViewingsInProgress => 'primary',
            self::Leased => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
