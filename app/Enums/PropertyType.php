<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyType: string
{
    case Apartment = 'apartment';
    case Studio = 'studio';
    case Villa = 'villa';
    case Duplex = 'duplex';
    case Room = 'room';
    case Chalet = 'chalet';
    case Office = 'office';
    case Shop = 'shop';

    public function label(): string
    {
        return match ($this) {
            self::Apartment => 'شقة',
            self::Studio => 'استوديو',
            self::Villa => 'فيلا',
            self::Duplex => 'دوبلكس',
            self::Room => 'غرفة',
            self::Chalet => 'شاليه',
            self::Office => 'مكتب إداري',
            self::Shop => 'محل تجاري',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Apartment, self::Studio, self::Duplex => 'primary',
            self::Villa, self::Chalet => 'success',
            self::Room => 'info',
            self::Office, self::Shop => 'warning',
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
