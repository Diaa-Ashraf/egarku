<?php

declare(strict_types=1);

namespace App\Filament\Resources\FeatureWaitlists\Tables;

use App\Models\FeatureFlag;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeatureWaitlistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('featureFlag.name_ar')
                    ->label('الميزة')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('city.name')
                    ->label('المحافظة')
                    ->placeholder('-'),

                TextColumn::make('role_type')
                    ->label('الصفة')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'landlord' => 'success',
                        'tenant' => 'info',
                        'company' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'landlord' => 'مالك',
                        'tenant' => 'مستأجر',
                        'company' => 'شركة',
                        default => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('feature_key')
                    ->label('الميزة')
                    ->options(fn (): array => FeatureFlag::query()->orderBy('name_ar')->pluck('name_ar', 'key')->toArray()),

                SelectFilter::make('role_type')
                    ->label('الصفة')
                    ->options([
                        'landlord' => 'مالك',
                        'tenant' => 'مستأجر',
                        'company' => 'شركة',
                    ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
