<?php

declare(strict_types=1);

namespace App\Filament\Resources\Ads\Pages;

use App\Filament\Resources\Ads\AdResource;
use App\Models\AdImage;
use App\Services\RoomRentalService;
use Filament\Resources\Pages\CreateRecord;

class CreateAd extends CreateRecord
{
    protected static string $resource = AdResource::class;

    protected array $images = [];

    protected array $roomData = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Hold uploaded image paths and room rental attributes until the ad record exists
        $this->images = $data['images'] ?? [];
        unset($data['images']);

        $this->roomData = app(RoomRentalService::class)->extractAdminRoomFormData($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! empty($this->images)) {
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
