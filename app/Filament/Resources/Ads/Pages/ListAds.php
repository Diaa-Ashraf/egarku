<?php

namespace App\Filament\Resources\Ads\Pages;

use App\Filament\Resources\Ads\AdResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAds extends ListRecords
{
    protected static string $resource = AdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import_ads')
                ->label('استيراد من Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->visible(fn (): bool => auth('admin')->user()?->can('ads.create')
                    || auth('admin')->user()?->can('ads.manage')
                    || false)
                ->url(AdResource::getUrl('import')),
            CreateAction::make(),
        ];
    }
}
