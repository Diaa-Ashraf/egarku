<?php

declare(strict_types=1);

namespace App\Filament\Resources\MarketingPackageOrders\Pages;

use App\Filament\Resources\MarketingPackageOrders\MarketingPackageOrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMarketingPackageOrder extends EditRecord
{
    protected static string $resource = MarketingPackageOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
