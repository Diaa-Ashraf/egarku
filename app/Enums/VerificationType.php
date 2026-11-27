<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationType: string
{
    case IdentityKyc = 'identity_kyc';
    case CommercialRegister = 'commercial_register';
    case OwnershipProof = 'ownership_proof';
    case ListingProof = 'listing_proof';

    public function label(): string
    {
        return match ($this) {
            self::IdentityKyc => 'توثيق الهوية الشخصية',
            self::CommercialRegister => 'سجل تجاري / شركة',
            self::OwnershipProof => 'إثبات ملكية (مالك وليس وسيط)',
            self::ListingProof => 'توثيق إعلان عقاري (إعلان موثّق)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::IdentityKyc => 'info',
            self::CommercialRegister => 'primary',
            self::OwnershipProof, self::ListingProof => 'success',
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
