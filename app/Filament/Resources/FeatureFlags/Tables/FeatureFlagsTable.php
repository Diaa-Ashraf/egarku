<?php

declare(strict_types=1);

namespace App\Filament\Resources\FeatureFlags\Tables;

use App\Enums\FeatureFlagStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeatureFlagsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('phase')
            ->columns([
                TextColumn::make('name_ar')
                    ->label('الميزة')
                    ->searchable()
                    ->weight('medium'),

                TextColumn::make('key')
                    ->label('المعرّف')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('phase')
                    ->label('المرحلة')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => (int) $state === 1 ? 'المرحلة 1' : 'المرحلة 2')
                    ->color(fn (mixed $state): string => (int) $state === 1 ? 'primary' : 'info'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof FeatureFlagStatus) {
                            return $state->label();
                        }

                        return FeatureFlagStatus::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof FeatureFlagStatus) {
                            return $state->color();
                        }

                        return FeatureFlagStatus::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('waitlists_count')
                    ->label('المسجلين بالانتظار')
                    ->sortable(),

                TextColumn::make('activated_at')
                    ->label('تاريخ التفعيل')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('غير مفعّل بعد')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(FeatureFlagStatus::options()),

                SelectFilter::make('phase')
                    ->label('المرحلة')
                    ->options([
                        1 => 'المرحلة 1',
                        2 => 'المرحلة 2',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
