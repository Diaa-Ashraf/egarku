<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateInvoices;

use App\Enums\CorporateInvoiceStatus;
use App\Filament\Resources\CorporateInvoices\Pages\ListCorporateInvoices;
use App\Filament\Resources\CorporateInvoices\Tables\CorporateInvoicesTable;
use App\Models\CorporateInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CorporateInvoiceResource extends Resource
{
    protected static ?string $model = CorporateInvoice::class;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    protected static ?string $navigationLabel = 'فواتير الشركات B2B';

    protected static ?string $modelLabel = 'فاتورة شركة';

    protected static ?string $pluralModelLabel = 'فواتير الشركات';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static string|UnitEnum|null $navigationGroup = 'سكن الشركات B2B';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('b2b.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = CorporateInvoice::query()
            ->whereIn('status', [CorporateInvoiceStatus::Issued->value, CorporateInvoiceStatus::Overdue->value])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['corporateAccount']);
    }

    public static function table(Table $table): Table
    {
        return CorporateInvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorporateInvoices::route('/'),
        ];
    }
}
