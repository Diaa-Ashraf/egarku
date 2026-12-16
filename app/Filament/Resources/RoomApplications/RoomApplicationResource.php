<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoomApplications;

use App\Enums\RoomApplicationStatus;
use App\Filament\Resources\RoomApplications\Pages\ListRoomApplications;
use App\Filament\Resources\RoomApplications\Tables\RoomApplicationsTable;
use App\Models\RoomApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RoomApplicationResource extends Resource
{
    protected static ?string $model = RoomApplication::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'طلبات استئجار الغرف';

    protected static ?string $modelLabel = 'طلب غرفة';

    protected static ?string $pluralModelLabel = 'طلبات استئجار الغرف';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home-modern';

    protected static string|UnitEnum|null $navigationGroup = 'العقود والتشغيل';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('rooms.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = RoomApplication::query()
            ->where('status', RoomApplicationStatus::Pending->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'roomListing',
                'ad',
                'applicant',
                'contract',
                'contract.payments:id,contract_id,status,transaction_id',
                'contract.payments.transaction:id,status',
            ]);
    }

    public static function table(Table $table): Table
    {
        return RoomApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomApplications::route('/'),
        ];
    }
}
