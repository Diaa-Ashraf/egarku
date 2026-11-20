<?php

declare(strict_types=1);

namespace App\Filament\Resources\RentalContracts\Pages;

use App\Filament\Resources\RentalContracts\RentalContractResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRentalContract extends CreateRecord
{
    protected static string $resource = RentalContractResource::class;
}
