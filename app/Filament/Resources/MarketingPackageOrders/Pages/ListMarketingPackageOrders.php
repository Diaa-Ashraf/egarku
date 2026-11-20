<?php

declare(strict_types=1);

namespace App\Filament\Resources\MarketingPackageOrders\Pages;

use App\Filament\Resources\MarketingPackageOrders\MarketingPackageOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListMarketingPackageOrders extends ListRecords
{
    protected static string $resource = MarketingPackageOrderResource::class;
}
