<?php

declare(strict_types=1);

namespace App\Enums;

enum CorporateBillingCycle: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'أسبوعي',
            self::Monthly => 'شهري',
            self::Quarterly => 'ربع سنوي',
        };
    }
}
