<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Pages;

use App\Filament\Resources\AdReports\AdReportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdReport extends EditRecord
{
    protected static string $resource = AdReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
