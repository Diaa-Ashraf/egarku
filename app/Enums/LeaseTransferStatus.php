<?php

declare(strict_types=1);

namespace App\Enums;

enum LeaseTransferStatus: string
{
    case Listed = 'listed';
    case PendingLandlordApproval = 'pending_landlord_approval';
    case Approved = 'approved';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Listed => 'معروض للنقل',
            self::PendingLandlordApproval => 'بانتظار موافقة المالك',
            self::Approved => 'موافق عليه',
            self::Completed => 'تم نقل العقد',
            self::Cancelled => 'ملغي',
        };
    }
}
