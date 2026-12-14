<?php

declare(strict_types=1);

namespace App\Enums;

enum HandoverReportType: string
{
    case Checkin = 'checkin';
    case Checkout = 'checkout';

    public function label(): string
    {
        return match ($this) {
            self::Checkin => 'محضر استلام (دخول)',
            self::Checkout => 'محضر تسليم (خروج)',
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
