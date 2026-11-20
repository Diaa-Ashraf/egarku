<?php

declare(strict_types=1);

namespace App\Filament\Resources\VerificationRequests;

use App\Enums\VerificationStatus;
use App\Filament\Resources\VerificationRequests\Pages\EditVerificationRequest;
use App\Filament\Resources\VerificationRequests\Pages\ListVerificationRequests;
use App\Filament\Resources\VerificationRequests\Schemas\VerificationRequestForm;
use App\Filament\Resources\VerificationRequests\Tables\VerificationRequestsTable;
use App\Models\VerificationRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VerificationRequestResource extends Resource
{
    protected static ?string $model = VerificationRequest::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'طلبات التوثيق';

    protected static ?string $modelLabel = 'طلب توثيق';

    protected static ?string $pluralModelLabel = 'طلبات التوثيق';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'الثقة والامتثال';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('verifications.manage') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = VerificationRequest::query()
            ->where('status', VerificationStatus::Pending->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user:id,name,phone',
            'vendorProfile:id,display_name',
            'ad:id,title',
            'reviewer:id,name',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return VerificationRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VerificationRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVerificationRequests::route('/'),
            'edit' => EditVerificationRequest::route('/{record}/edit'),
        ];
    }
}
