<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Tables;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Filament\Resources\Ads\AdResource;
use App\Models\AdReport;
use App\Services\AdReportService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
                    ->url(fn (AdReport $record): ?string => $record->ad ? AdResource::getUrl('edit', ['record' => $record->ad_id]) : null)
                    ->openUrlInNewTab(),

                TextColumn::make('reporter.name')
                    ->label('المُبلّغ')
                    ->searchable(),

                TextColumn::make('reportedUser.name')
                    ->label('المعلن')
                    ->placeholder('-')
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

                TextColumn::make('action_taken')
                    ->label('القرار')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof AdReportAction) {
                            return $state->label();
                        }

                        return AdReportAction::tryFrom((string) ($state ?? 'none'))?->label() ?? 'بانتظار القرار';
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof AdReportAction) {
                            return $state->color();
                        }

                        return AdReportAction::tryFrom((string) ($state ?? 'none'))?->color() ?? 'gray';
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
                Action::make('mark_under_review')
                    ->label('قيد المراجعة')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->visible(fn (AdReport $record): bool => $record->status === AdReportStatus::Pending)
                    ->form([
                        Textarea::make('note')
                            ->label('ملاحظة فريق المراجعة')
                            ->nullable(),
                    ])
                    ->action(function (AdReport $record, array $data): void {
                        app(AdReportService::class)->markUnderReview(
                            $record,
                            $data['note'] ?? null,
                            auth('admin')->id()
                        );
                        FilamentNotification::make()
                            ->title('تم تحويل البلاغ إلى قيد المراجعة')
                            ->info()
                            ->send();
                    }),

                Action::make('confirm_violation')
                    ->label('تأكيد واتخاذ قرار')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->visible(fn (AdReport $record): bool => in_array($record->status, [
                        AdReportStatus::Pending,
                        AdReportStatus::UnderReview,
                    ], true))
                    ->form([
                        Select::make('action_taken')
                            ->label('القرار الإداري')
                            ->options([
                                AdReportAction::WarningSent->value => AdReportAction::WarningSent->label(),
                                AdReportAction::AdHidden->value => AdReportAction::AdHidden->label(),
                                AdReportAction::UserBanned->value => AdReportAction::UserBanned->label(),
                            ])
                            ->default(AdReportAction::AdHidden->value)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('ملاحظات الإدارة وسبب القرار')
                            ->nullable(),
                    ])
                    ->action(function (AdReport $record, array $data): void {
                        $actionValue = (string) ($data['action_taken'] ?? AdReportAction::AdHidden->value);
                        $rejectAd = in_array($actionValue, [
                            AdReportAction::AdHidden->value,
                            AdReportAction::UserBanned->value,
                        ], true);

                        app(AdReportService::class)->confirmViolation(
                            $record,
                            $data['admin_notes'] ?? null,
                            auth('admin')->id(),
                            $rejectAd,
                            $actionValue
                        );
                        FilamentNotification::make()
                            ->title('تم تسجيل القرار الإداري وتحديث حالة البلاغ')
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
