<?php

declare(strict_types=1);

namespace App\Filament\Resources\RentalContracts;

use App\Filament\Resources\RentalContracts\Pages\CreateRentalContract;
use App\Filament\Resources\RentalContracts\Pages\EditRentalContract;
use App\Filament\Resources\RentalContracts\Pages\ListRentalContracts;
use App\Filament\Resources\RentalContracts\Schemas\RentalContractForm;
use App\Filament\Resources\RentalContracts\Tables\RentalContractsTable;
use App\Models\RentalContract;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RentalContractResource extends Resource
{
    protected static ?string $model = RentalContract::class;

    protected static ?string $recordTitleAttribute = 'contract_number';

    protected static ?string $navigationLabel = 'عقود الإيجار';

    protected static ?string $modelLabel = 'عقد إيجار';

    protected static ?string $pluralModelLabel = 'عقود الإيجار';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'العقود والتشغيل';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('contracts.manage') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['ad:id,title', 'landlord:id,name', 'tenant:id,name'])
            ->withCount('payments');
    }

    public static function form(Schema $schema): Schema
    {
        return RentalContractForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RentalContractsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRentalContracts::route('/'),
            'create' => CreateRentalContract::route('/create'),
            'edit' => EditRentalContract::route('/{record}/edit'),
        ];
    }
}
