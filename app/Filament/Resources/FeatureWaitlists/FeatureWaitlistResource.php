<?php

declare(strict_types=1);

namespace App\Filament\Resources\FeatureWaitlists;

use App\Filament\Resources\FeatureWaitlists\Pages\ListFeatureWaitlists;
use App\Filament\Resources\FeatureWaitlists\Tables\FeatureWaitlistsTable;
use App\Models\FeatureWaitlist;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FeatureWaitlistResource extends Resource
{
    protected static ?string $model = FeatureWaitlist::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'قائمة انتظار المنتجات';

    protected static ?string $modelLabel = 'طلب انتظار';

    protected static ?string $pluralModelLabel = 'قائمة انتظار المنتجات';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static string|UnitEnum|null $navigationGroup = 'النظام';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('features.manage') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'featureFlag:key,name_ar',
            'city:id,name',
            'user:id,name',
        ]);
    }

    public static function table(Table $table): Table
    {
        return FeatureWaitlistsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeatureWaitlists::route('/'),
        ];
    }
}
