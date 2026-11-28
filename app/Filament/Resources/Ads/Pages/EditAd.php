<?php

declare(strict_types=1);

namespace App\Filament\Resources\Ads\Pages;

use App\Filament\Resources\Ads\AdResource;
use App\Models\AdImage;
use App\Services\RoomRentalService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditAd extends EditRecord
{
    protected static string $resource = AdResource::class;

    protected array $images = [];

    protected array $roomData = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['images'] = $this->record->images->pluck('path')->toArray();

        return array_merge(
            $data,
            app(RoomRentalService::class)->getAdminRoomFormDefaults($this->record)
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Hold uploaded image paths and room rental attributes outside the Ad model payload
        $this->images = $data['images'] ?? [];
        unset($data['images']);

        $this->roomData = app(RoomRentalService::class)->extractAdminRoomFormData($data);

        return $data;
    }

    protected function afterSave(): void
    {
        if (! empty($this->images)) {
            AdImage::where('ad_id', $this->record->id)->delete();

            foreach ($this->images as $index => $imagePath) {
                AdImage::create([
                    'ad_id' => $this->record->id,
                    'path' => $imagePath,
                    'is_main' => $index === 0,
                    'sort_order' => $index,
                ]);
            }
        }

        app(RoomRentalService::class)->syncFromAdminForm($this->record, $this->roomData);
    }
}
