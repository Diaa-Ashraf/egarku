<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case ViewingScheduled = 'viewing_scheduled';
    case Negotiating = 'negotiating';
    case ClosedWon = 'closed_won';
    case ClosedLost = 'closed_lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'عميل جديد',
            self::Contacted => 'تم التواصل',
            self::ViewingScheduled => 'معاينة مجدولة',
            self::Negotiating => 'قيد التفاوض',
            self::ClosedWon => 'تم التعاقد',
            self::ClosedLost => 'ملغي / غير مناسب',
        };
    }
}
