<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateAccounts;

use App\Enums\CorporateAccountStatus;
use App\Filament\Resources\CorporateAccounts\Pages\ListCorporateAccounts;
use App\Filament\Resources\CorporateAccounts\Tables\CorporateAccountsTable;
use App\Models\CorporateAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CorporateAccountResource extends Resource
{
    protected static ?string $model = CorporateAccount::class;

    protected static ?string $recordTitleAttribute = 'company_name';

    protected static ?string $navigationLabel = 'حسابات الشركات B2B';

    protected static ?string $modelLabel = 'حساب شركة';

    protected static ?string $pluralModelLabel = 'حسابات الشركات';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|UnitEnum|null $navigationGroup = 'سكن الشركات B2B';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('b2b.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = CorporateAccount::query()
            ->where('status', CorporateAccountStatus::PendingVerification->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['owner']);
    }

    public static function table(Table $table): Table
    {
        return CorporateAccountsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorporateAccounts::route('/'),
        ];
    }
}
