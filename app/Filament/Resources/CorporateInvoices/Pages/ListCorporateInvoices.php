<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateInvoices\Pages;

use App\Filament\Resources\CorporateInvoices\CorporateInvoiceResource;
use Filament\Resources\Pages\ListRecords;

class ListCorporateInvoices extends ListRecords
{
    protected static string $resource = CorporateInvoiceResource::class;
}
