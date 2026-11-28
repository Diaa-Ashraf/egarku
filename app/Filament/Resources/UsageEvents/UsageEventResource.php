<?php

declare(strict_types=1);

namespace App\Filament\Resources\UsageEvents;

use App\Enums\UsageEventType;
use App\Filament\Resources\UsageEvents\Pages\ListUsageEvents;
use App\Models\UsageEvent;
use App\Support\CacheVersion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UsageEventResource extends Resource
{
    protected static ?string $model = UsageEvent::class;

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $navigationLabel = 'سجل أحداث الاستخدام';

    protected static ?string $modelLabel = 'حدث استخدام';

    protected static ?string $pluralModelLabel = 'سجل أحداث الاستخدام';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'التحليلات';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can('analytics.view') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $zeroResults = CacheVersion::remember(
            'usage_events',
            'zero_results_badge',
            [],
            120,
            static fn (): int => UsageEvent::query()
                ->where('event_type', UsageEventType::ZeroResultSearch->value)
                ->where('created_at', '>=', now()->subDay())
                ->count()
        );

        return $zeroResults > 0 ? (string) $zeroResults : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['ad:id,title', 'area:id,name', 'marketplace:id,name', 'user:id,name']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('event_type')
                    ->label('الحدث')
                    ->badge()
                    ->color(fn (mixed $state): string => $state instanceof UsageEventType ? $state->color() : (UsageEventType::tryFrom((string) $state)?->color() ?? 'gray'))
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof UsageEventType ? $state->label() : (UsageEventType::tryFrom((string) $state)?->label() ?? (string) $state)),

                TextColumn::make('ad.title')
                    ->label('الإعلان')
                    ->limit(30)
                    ->placeholder('-'),

                TextColumn::make('area.name')
                    ->label('المنطقة')
                    ->placeholder('-'),

                TextColumn::make('marketplace.name')
                    ->label('السوق')
                    ->placeholder('-'),

                TextColumn::make('meta.query')
                    ->label('كلمة البحث / السؤال')
                    ->state(fn (UsageEvent $record): ?string => $record->meta['query'] ?? $record->meta['question'] ?? null)
                    ->limit(40)
                    ->placeholder('-'),

                TextColumn::make('user.name')
                    ->label('المستخدم')
                    ->placeholder('زائر'),

                TextColumn::make('created_at')
                    ->label('التوقيت')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->label('نوع الحدث')
                    ->options(UsageEventType::options()),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsageEvents::route('/'),
        ];
    }
}
