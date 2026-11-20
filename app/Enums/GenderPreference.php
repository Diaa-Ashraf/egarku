<?php

declare(strict_types=1);

namespace App\Enums;

enum GenderPreference: string
{
    case Any = 'any';
    case MaleOnly = 'male_only';
    case FemaleOnly = 'female_only';

    public function label(): string
    {
        return match ($this) {
            self::Any => 'غير محدد (الكل)',
            self::MaleOnly => 'ذكور فقط',
            self::FemaleOnly => 'إناث فقط',
        };
    }
}
