<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateHousingRequests\Pages;

use App\Filament\Resources\CorporateHousingRequests\CorporateHousingRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListCorporateHousingRequests extends ListRecords
{
    protected static string $resource = CorporateHousingRequestResource::class;
}
