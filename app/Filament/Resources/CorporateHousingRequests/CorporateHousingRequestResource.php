<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateHousingRequests;

use App\Enums\CorporateRequestStatus;
use App\Filament\Resources\CorporateHousingRequests\Pages\ListCorporateHousingRequests;
use App\Filament\Resources\CorporateHousingRequests\Tables\CorporateHousingRequestsTable;
use App\Models\CorporateHousingRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CorporateHousingRequestResource extends Resource
{
    protected static ?string $model = CorporateHousingRequest::class;

    protected static ?string $recordTitleAttribute = 'request_number';

    protected static ?string $navigationLabel = 'طلبات سكن الشركات';

    protected static ?string $modelLabel = 'طلب سكن شركة';

    protected static ?string $pluralModelLabel = 'طلبات سكن الشركات';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'سكن الشركات B2B';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('b2b.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = CorporateHousingRequest::query()
            ->where('status', CorporateRequestStatus::Submitted->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['corporateAccount', 'city', 'area']);
    }

    public static function table(Table $table): Table
    {
        return CorporateHousingRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorporateHousingRequests::route('/'),
        ];
    }
}
