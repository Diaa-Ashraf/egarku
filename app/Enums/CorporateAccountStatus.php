<?php

declare(strict_types=1);

namespace App\Enums;

enum CorporateAccountStatus: string
{
    case PendingVerification = 'pending_verification';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'قيد المراجعة والتوثيق',
            self::Active => 'نشط وموثق',
            self::Suspended => 'موقوف',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingVerification => 'warning',
            self::Active => 'success',
            self::Suspended => 'danger',
        };
    }
}
