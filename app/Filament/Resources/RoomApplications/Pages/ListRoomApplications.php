<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoomApplications\Pages;

use App\Filament\Resources\RoomApplications\RoomApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListRoomApplications extends ListRecords
{
    protected static string $resource = RoomApplicationResource::class;
}
