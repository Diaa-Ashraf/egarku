<?php

declare(strict_types=1);

namespace App\Enums;

enum DepositEscrowStatus: string
{
    case PendingFunding = 'pending_funding';
    case Held = 'held';
    case InspectionPending = 'inspection_pending';
    case Disputed = 'disputed';
    case Released = 'released';
    case PartiallyReleased = 'partially_released';

    public function label(): string
    {
        return match ($this) {
            self::PendingFunding => 'بانتظار إيداع التأمين',
            self::Held => 'محفوظ في الضمان',
            self::InspectionPending => 'قيد معاينة التسليم',
            self::Disputed => 'متنازع عليه',
            self::Released => 'تم رد التأمين بالكامل',
            self::PartiallyReleased => 'تمت التسوية الجزئية',
        };
    }
}
