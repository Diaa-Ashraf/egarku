<?php

declare(strict_types=1);

namespace App\Filament\Resources\TenantMatchProfiles\Tables;

use App\Models\TenantMatchProfile;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TenantMatchProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('المستأجر')
                    ->searchable(),

                TextColumn::make('title')
                    ->label('عنوان الطلب')
                    ->placeholder('طلب بحث تلقائي')
                    ->limit(35)
                    ->searchable(),

                TextColumn::make('city.name')
                    ->label('المحافظة')
                    ->placeholder('-'),

                TextColumn::make('marketplace.name')
                    ->label('السوق')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('budget_max')
                    ->label('الميزانية')
                    ->formatStateUsing(static function (TenantMatchProfile $record): string {
                        if ($record->budget_min !== null && $record->budget_max !== null) {
                            return number_format((float) $record->budget_min).' - '.number_format((float) $record->budget_max).' ج.م';
                        }
                        if ($record->budget_max !== null) {
                            return 'حتى '.number_format((float) $record->budget_max).' ج.م';
                        }
                        if ($record->budget_min !== null) {
                            return 'من '.number_format((float) $record->budget_min).' ج.م';
                        }

                        return '-';
                    }),

                TextColumn::make('move_in_date')
                    ->label('تاريخ السكن')
                    ->date('d/m/Y')
                    ->placeholder('-'),

                TextColumn::make('min_match_score')
                    ->label('حد التطابق')
                    ->suffix('%'),

                TextColumn::make('alert_logs_count')
                    ->label('تنبيهات مرسلة')
                    ->sortable(),

                TextColumn::make('invitations_count')
                    ->label('دعوات معاينة')
                    ->sortable(),

                IconColumn::make('notify_instant')
                    ->label('تنبيه فوري')
                    ->boolean(),

                IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('city_id')
                    ->label('المحافظة')
                    ->relationship('city', 'name'),

                TernaryFilter::make('is_active')
                    ->label('نشط'),

                TernaryFilter::make('notify_instant')
                    ->label('تنبيه فوري'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
