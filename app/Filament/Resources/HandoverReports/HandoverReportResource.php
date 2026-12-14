<?php

declare(strict_types=1);

namespace App\Filament\Resources\HandoverReports;

use App\Enums\HandoverReportStatus;
use App\Filament\Resources\HandoverReports\Pages\EditHandoverReport;
use App\Filament\Resources\HandoverReports\Pages\ListHandoverReports;
use App\Filament\Resources\HandoverReports\Schemas\HandoverReportForm;
use App\Filament\Resources\HandoverReports\Tables\HandoverReportsTable;
use App\Models\HandoverReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class HandoverReportResource extends Resource
{
    protected static ?string $model = HandoverReport::class;

    protected static ?string $recordTitleAttribute = 'report_number';

    protected static ?string $navigationLabel = 'محاضر الاستلام المصوّرة';

    protected static ?string $modelLabel = 'محضر استلام';

    protected static ?string $pluralModelLabel = 'محاضر الاستلام المصوّرة';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'الثقة والامتثال';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('inspections.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = HandoverReport::query()
            ->where('status', HandoverReportStatus::Disputed->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'creator:id,name,phone',
                'counterparty:id,name,phone',
                'ad:id,title',
            ])
            ->withCount('media');
    }

    public static function form(Schema $schema): Schema
    {
        return HandoverReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HandoverReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHandoverReports::route('/'),
            'edit' => EditHandoverReport::route('/{record}/edit'),
        ];
    }
}
