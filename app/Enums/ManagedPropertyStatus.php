<?php

declare(strict_types=1);

namespace App\Enums;

enum ManagedPropertyStatus: string
{
    case Onboarding = 'onboarding';
    case Active = 'active';
    case Paused = 'paused';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Onboarding => 'قيد التجهيز والتصوير',
            self::Active => 'تحت الإدارة النشطة',
            self::Paused => 'متوقف مؤقتاً',
            self::Terminated => 'منتهي',
        };
    }
}
