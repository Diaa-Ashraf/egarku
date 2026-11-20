<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Tables;

use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Models\AdReport;
use App\Services\AdReportService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('ad.title')
                    ->label('الإعلان')
                    ->limit(35)
                    ->searchable()
                    ->url(fn (AdReport $record): ?string => $record->ad_id ? url("/admin/ads/{$record->ad_id}/edit") : null)
                    ->openUrlInNewTab(),

                TextColumn::make('reporter.name')
                    ->label('المُبلّغ')
                    ->searchable(),

                TextColumn::make('reason')
                    ->label('السبب')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof AdReportReason) {
                            return $state->label();
                        }

                        return AdReportReason::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof AdReportReason) {
                            return $state->color();
                        }

                        return AdReportReason::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof AdReportStatus) {
                            return $state->label();
                        }

                        return AdReportStatus::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof AdReportStatus) {
                            return $state->color();
                        }

                        return AdReportStatus::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('reviewer.name')
                    ->label('المراجع')
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('reason')
                    ->label('سبب البلاغ')
                    ->options(AdReportReason::options()),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(AdReportStatus::options()),
            ])
            ->recordActions([
                Action::make('confirm_violation')
                    ->label('تأكيد المخالفة')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->visible(fn (AdReport $record): bool => in_array($record->status, [
                        AdReportStatus::Pending,
                        AdReportStatus::UnderReview,
                    ], true))
                    ->form([
                        Textarea::make('admin_notes')
                            ->label('ملاحظات الإدارة')
                            ->nullable(),
                        Toggle::make('reject_ad')
                            ->label('رفض وإخفاء الإعلان')
                            ->default(true),
                    ])
                    ->action(function (AdReport $record, array $data): void {
                        app(AdReportService::class)->confirmViolation(
                            $record,
                            $data['admin_notes'] ?? null,
                            auth('admin')->id(),
                            (bool) ($data['reject_ad'] ?? true)
                        );
                        FilamentNotification::make()
                            ->title('تم تأكيد المخالفة وتطبيق الإجراء على الإعلان')
                            ->danger()
                            ->send();
                    }),

                Action::make('dismiss')
                    ->label('رفض البلاغ')
                    ->icon('heroicon-o-check')
                    ->color('gray')
                    ->visible(fn (AdReport $record): bool => in_array($record->status, [
                        AdReportStatus::Pending,
                        AdReportStatus::UnderReview,
                    ], true))
                    ->form([
                        Textarea::make('admin_notes')
                            ->label('سبب الرفض')
                            ->nullable(),
                    ])
                    ->action(function (AdReport $record, array $data): void {
                        app(AdReportService::class)->dismiss(
                            $record,
                            $data['admin_notes'] ?? null,
                            auth('admin')->id()
                        );
                        FilamentNotification::make()
                            ->title('تم رفض البلاغ')
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
            ]);
    }
}
