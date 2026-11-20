<?php

declare(strict_types=1);

namespace App\Enums;

enum AdvertiserRole: string
{
    case Owner = 'owner';
    case Broker = 'broker';
    case Developer = 'developer';
    case Company = 'company';
    case RoomHost = 'room_host';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'مالك مباشر',
            self::Broker => 'وسيط عقاري',
            self::Developer => 'مطور عقاري',
            self::Company => 'شركة',
            self::RoomHost => 'مستضيف غرف',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'success',
            self::Broker => 'warning',
            self::Developer => 'primary',
            self::Company => 'info',
            self::RoomHost => 'gray',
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
