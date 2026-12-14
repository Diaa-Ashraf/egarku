<?php

declare(strict_types=1);

namespace App\Filament\Resources\HandoverReports\Pages;

use App\Filament\Resources\HandoverReports\HandoverReportResource;
use Filament\Resources\Pages\ListRecords;

class ListHandoverReports extends ListRecords
{
    protected static string $resource = HandoverReportResource::class;
}
