<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractType: string
{
    case Standard = 'standard';
    case RoomShare = 'room_share';
    case B2bCorporate = 'b2b_corporate';
    case GuaranteedRent = 'guaranteed_rent';
    case LeaseTransfer = 'lease_transfer';
    case ManagedShortTerm = 'managed_short_term';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'عقد إيجار قياسي',
            self::RoomShare => 'عقد إيجار بالغرفة',
            self::B2bCorporate => 'عقد سكن شركات (B2B)',
            self::GuaranteedRent => 'عقد إيجار مضمون',
            self::LeaseTransfer => 'عقد نقل إيجار',
            self::ManagedShortTerm => 'عقد مفروش مُدار',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Standard => 'gray',
            self::RoomShare => 'info',
            self::B2bCorporate => 'primary',
            self::GuaranteedRent => 'success',
            self::LeaseTransfer => 'warning',
            self::ManagedShortTerm => 'success',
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
