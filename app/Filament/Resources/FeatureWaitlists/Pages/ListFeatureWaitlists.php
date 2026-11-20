<?php

declare(strict_types=1);

namespace App\Filament\Resources\FeatureWaitlists\Pages;

use App\Filament\Resources\FeatureWaitlists\FeatureWaitlistResource;
use Filament\Resources\Pages\ListRecords;

class ListFeatureWaitlists extends ListRecords
{
    protected static string $resource = FeatureWaitlistResource::class;
}
