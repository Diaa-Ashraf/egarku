<?php

declare(strict_types=1);

namespace App\Enums;

enum CorporateRequestStatus: string
{
    case Submitted = 'submitted';
    case Quoting = 'quoting';
    case Allocated = 'allocated';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'مُرسل',
            self::Quoting => 'جاري تجهيز العرض',
            self::Allocated => 'تم تخصيص الوحدات',
            self::Active => 'نشط',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغي',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Quoting => 'warning',
            self::Allocated, self::Active => 'success',
            self::Completed => 'gray',
            self::Cancelled => 'danger',
        };
    }
}
