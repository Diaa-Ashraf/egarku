<?php

declare(strict_types=1);

namespace App\Enums;

enum FeatureFlagStatus: string
{
    case Off = 'off';
    case Waitlist = 'waitlist';
    case Pilot = 'pilot';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Off => 'معطّل',
            self::Waitlist => 'قائمة انتظار (قريباً)',
            self::Pilot => 'تشغيل تجريبي (Pilot)',
            self::Live => 'مفعّل للجميع',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Off => 'gray',
            self::Waitlist => 'warning',
            self::Pilot => 'info',
            self::Live => 'success',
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
