<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationType: string
{
    case IdentityKyc = 'identity_kyc';
    case CommercialRegister = 'commercial_register';
    case OwnershipProof = 'ownership_proof';

    public function label(): string
    {
        return match ($this) {
            self::IdentityKyc => 'توثيق الهوية الشخصية',
            self::CommercialRegister => 'سجل تجاري / شركة',
            self::OwnershipProof => 'إثبات ملكية (مالك وليس وسيط)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::IdentityKyc => 'info',
            self::CommercialRegister => 'primary',
            self::OwnershipProof => 'success',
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
