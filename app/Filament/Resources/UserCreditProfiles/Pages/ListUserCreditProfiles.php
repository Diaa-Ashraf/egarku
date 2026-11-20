<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserCreditProfiles\Pages;

use App\Filament\Resources\UserCreditProfiles\UserCreditProfileResource;
use Filament\Resources\Pages\ListRecords;

class ListUserCreditProfiles extends ListRecords
{
    protected static string $resource = UserCreditProfileResource::class;
}
