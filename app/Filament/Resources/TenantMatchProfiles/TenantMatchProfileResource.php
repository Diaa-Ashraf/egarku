<?php

declare(strict_types=1);

namespace App\Filament\Resources\TenantMatchProfiles;

use App\Filament\Resources\TenantMatchProfiles\Pages\ListTenantMatchProfiles;
use App\Filament\Resources\TenantMatchProfiles\Tables\TenantMatchProfilesTable;
use App\Models\TenantMatchProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TenantMatchProfileResource extends Resource
{
    protected static ?string $model = TenantMatchProfile::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'ملفات التطابق (الطلب)';

    protected static ?string $modelLabel = 'طلب تطابق';

    protected static ?string $pluralModelLabel = 'ملفات التطابق (الطلب)';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'التطابق والطلبات';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('matching.view') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'user:id,name,phone',
                'city:id,name',
                'marketplace:id,name',
            ])
            ->withCount(['alertLogs', 'invitations']);
    }

    public static function table(Table $table): Table
    {
        return TenantMatchProfilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTenantMatchProfiles::route('/'),
        ];
    }
}
