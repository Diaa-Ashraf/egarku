<?php

declare(strict_types=1);

namespace App\Enums;

enum GuaranteedRentStatus: string
{
    case Submitted = 'submitted';
    case UnderEvaluation = 'under_evaluation';
    case Quoted = 'quoted';
    case Active = 'active';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'مُرسل للمراجعة',
            self::UnderEvaluation => 'قيد التقييم الميداني',
            self::Quoted => 'تم تقديم عرض الضمان',
            self::Active => 'عقد ضمان نشط',
            self::Completed => 'مكتمل',
            self::Rejected => 'مرفوض',
        };
    }
}
