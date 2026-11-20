<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationLevel: string
{
    case None = 'none';
    case Identity = 'identity';
    case Business = 'business';
    case OwnerDirect = 'owner_direct';

    public function label(): string
    {
        return match ($this) {
            self::None => 'غير موثق',
            self::Identity => 'هوية موثقة',
            self::Business => 'شركة موثقة',
            self::OwnerDirect => 'مالك مباشر موثق',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::Identity => 'info',
            self::Business => 'primary',
            self::OwnerDirect => 'success',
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
