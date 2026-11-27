<?php

declare(strict_types=1);

namespace App\Filament\Resources\UsageEvents\Pages;

use App\Filament\Resources\UsageEvents\UsageEventResource;
use Filament\Resources\Pages\ListRecords;

class ListUsageEvents extends ListRecords
{
    protected static string $resource = UsageEventResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
