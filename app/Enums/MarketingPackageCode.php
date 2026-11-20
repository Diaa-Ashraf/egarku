<?php

declare(strict_types=1);

namespace App\Enums;

enum MarketingPackageCode: string
{
    case VacantBoostBasic = 'vacant_boost_basic';
    case VacantBoostPro = 'vacant_boost_pro';
    case RentIn7Days = 'rent_in_7_days';

    public function label(): string
    {
        return match ($this) {
            self::VacantBoostBasic => 'باقة التسويق السريع للوحدة الفاضية',
            self::VacantBoostPro => 'باقة التسويق والتأجير الشاملة',
            self::RentIn7Days => 'باقة شقتك بتتأجر في 7 أيام',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VacantBoostBasic => 'info',
            self::VacantBoostPro => 'primary',
            self::RentIn7Days => 'success',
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
