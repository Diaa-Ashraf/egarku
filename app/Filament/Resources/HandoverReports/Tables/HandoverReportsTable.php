<?php

declare(strict_types=1);

namespace App\Filament\Resources\HandoverReports\Tables;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use App\Models\HandoverReport;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HandoverReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('report_number')
                    ->label('رقم المحضر')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('property_title')
                    ->label('الوحدة')
                    ->limit(30)
                    ->searchable(),

                TextColumn::make('report_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof HandoverReportType
                        ? $state->label()
                        : (HandoverReportType::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color('info'),

                TextColumn::make('creator.name')
                    ->label('المنشئ')
                    ->searchable(),

                TextColumn::make('counterparty_name')
                    ->label('الطرف الآخر')
                    ->searchable(),

                TextColumn::make('media_count')
                    ->label('الوسائط')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof HandoverReportStatus
                        ? $state->label()
                        : (HandoverReportStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn (mixed $state): string => $state instanceof HandoverReportStatus
                        ? $state->color()
                        : (HandoverReportStatus::tryFrom((string) $state)?->color() ?? 'gray')),

                TextColumn::make('inspection_date')
                    ->label('تاريخ المعاينة')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(HandoverReportStatus::options()),

                SelectFilter::make('report_type')
                    ->label('النوع')
                    ->options(HandoverReportType::options()),
            ])
            ->recordActions([
                Action::make('open_public')
                    ->label('فتح المحضر المصوّر')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (HandoverReport $record): string => url("/inspections/share/{$record->share_token}"), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }
}
