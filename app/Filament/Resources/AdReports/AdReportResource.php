<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports;

use App\Enums\AdReportStatus;
use App\Filament\Resources\AdReports\Pages\EditAdReport;
use App\Filament\Resources\AdReports\Pages\ListAdReports;
use App\Filament\Resources\AdReports\RelationManagers\NotesRelationManager;
use App\Filament\Resources\AdReports\Schemas\AdReportForm;
use App\Filament\Resources\AdReports\Tables\AdReportsTable;
use App\Models\AdReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AdReportResource extends Resource
{
    protected static ?string $model = AdReport::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'بلاغات الإعلانات';

    protected static ?string $modelLabel = 'بلاغ إعلان';

    protected static ?string $pluralModelLabel = 'بلاغات الإعلانات';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|UnitEnum|null $navigationGroup = 'الثقة والامتثال';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('reports.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = AdReport::query()
            ->whereIn('status', [
                AdReportStatus::Pending->value,
                AdReportStatus::UnderReview->value,
            ])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'ad:id,title,status,is_flagged',
            'reporter:id,name,phone',
            'reportedUser:id,name,phone,is_banned',
            'reviewer:id,name',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return AdReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            NotesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdReports::route('/'),
            'edit' => EditAdReport::route('/{record}/edit'),
        ];
    }
}
