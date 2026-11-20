<?php

declare(strict_types=1);

namespace App\Enums;

enum ReviewDirection: string
{
    case TenantToLandlord = 'tenant_to_landlord';
    case LandlordToTenant = 'landlord_to_tenant';

    public function label(): string
    {
        return match ($this) {
            self::TenantToLandlord => 'تقييم المستأجر للمالك والوحدة',
            self::LandlordToTenant => 'تقييم المالك للمستأجر',
        };
    }
}
