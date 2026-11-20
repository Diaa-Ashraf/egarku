<?php

declare(strict_types=1);

namespace App\Enums;

enum RoomApplicationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Contracted = 'contracted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قيد المراجعة',
            self::Accepted => 'مقبول',
            self::Rejected => 'مرفوض',
            self::Withdrawn => 'ملغي من المتقدم',
            self::Contracted => 'تم إصدار العقد',
        };
    }
}
