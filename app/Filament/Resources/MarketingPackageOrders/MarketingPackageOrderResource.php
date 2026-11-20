<?php

declare(strict_types=1);

namespace App\Filament\Resources\MarketingPackageOrders;

use App\Enums\MarketingOrderStatus;
use App\Filament\Resources\MarketingPackageOrders\Pages\EditMarketingPackageOrder;
use App\Filament\Resources\MarketingPackageOrders\Pages\ListMarketingPackageOrders;
use App\Filament\Resources\MarketingPackageOrders\Schemas\MarketingPackageOrderForm;
use App\Filament\Resources\MarketingPackageOrders\Tables\MarketingPackageOrdersTable;
use App\Models\MarketingPackageOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MarketingPackageOrderResource extends Resource
{
    protected static ?string $model = MarketingPackageOrder::class;

    protected static ?string $recordTitleAttribute = 'order_number';

    protected static ?string $navigationLabel = 'طلبات باقات التسويق';

    protected static ?string $modelLabel = 'طلب تسويق وحدة';

    protected static ?string $pluralModelLabel = 'طلبات باقات التسويق';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'العقود والتشغيل';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('marketing_orders.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = MarketingPackageOrder::query()
            ->whereIn('status', [
                MarketingOrderStatus::Paid->value,
                MarketingOrderStatus::Onboarding->value,
                MarketingOrderStatus::MarketingActive->value,
                MarketingOrderStatus::ViewingsInProgress->value,
            ])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'ad:id,title',
            'user:id,name,phone',
            'assignedAdmin:id,name',
            'transaction:id,status,method',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return MarketingPackageOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketingPackageOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingPackageOrders::route('/'),
            'edit' => EditMarketingPackageOrder::route('/{record}/edit'),
        ];
    }
}
