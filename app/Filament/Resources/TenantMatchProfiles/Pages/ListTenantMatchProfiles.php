<?php

declare(strict_types=1);

namespace App\Filament\Resources\TenantMatchProfiles\Pages;

use App\Filament\Resources\TenantMatchProfiles\TenantMatchProfileResource;
use Filament\Resources\Pages\ListRecords;

class ListTenantMatchProfiles extends ListRecords
{
    protected static string $resource = TenantMatchProfileResource::class;
}
