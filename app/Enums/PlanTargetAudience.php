<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanTargetAudience: string
{
    case All = 'all';
    case Owner = 'owner';
    case Broker = 'broker';
    case Company = 'company';
    case RoomHost = 'room_host';

    public function label(): string
    {
        return match ($this) {
            self::All => 'الجميع',
            self::Owner => 'ملاك مباشرين',
            self::Broker => 'وسطاء ومعلنين',
            self::Company => 'شركات ومكاتب',
            self::RoomHost => 'مستضيفي غرف',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::All => 'gray',
            self::Owner => 'success',
            self::Broker => 'warning',
            self::Company => 'primary',
            self::RoomHost => 'info',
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
