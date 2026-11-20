<?php

declare(strict_types=1);

namespace App\Enums;

enum AvailabilityStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Rented = 'rented';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'متاحة',
            self::Reserved => 'محجوزة',
            self::Rented => 'مؤجرة',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Rented => 'danger',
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
