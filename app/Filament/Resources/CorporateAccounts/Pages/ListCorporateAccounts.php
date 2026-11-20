<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateAccounts\Pages;

use App\Filament\Resources\CorporateAccounts\CorporateAccountResource;
use Filament\Resources\Pages\ListRecords;

class ListCorporateAccounts extends ListRecords
{
    protected static string $resource = CorporateAccountResource::class;
}
