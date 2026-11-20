<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserCreditProfiles;

use App\Filament\Resources\UserCreditProfiles\Pages\ListUserCreditProfiles;
use App\Filament\Resources\UserCreditProfiles\Tables\UserCreditProfilesTable;
use App\Models\UserCreditProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserCreditProfileResource extends Resource
{
    protected static ?string $model = UserCreditProfile::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'التقييم الائتماني الإيجاري';

    protected static ?string $modelLabel = 'ملف ائتماني';

    protected static ?string $pluralModelLabel = 'التقييم الائتماني الإيجاري';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'العقود والتشغيل';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('credit_scores.manage') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user']);
    }

    public static function table(Table $table): Table
    {
        return UserCreditProfilesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserCreditProfiles::route('/'),
        ];
    }
}
