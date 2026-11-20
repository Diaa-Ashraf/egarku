<?php

declare(strict_types=1);

namespace App\Filament\Resources\MarketingPackageOrders\Tables;

use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use App\Models\MarketingPackageOrder;
use App\Services\MarketingOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MarketingPackageOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->weight('medium'),

                TextColumn::make('ad.title')
                    ->label('الإعلان')
                    ->limit(30)
                    ->searchable(),

                TextColumn::make('user.name')
                    ->label('المالك')
                    ->searchable(),

                TextColumn::make('package_code')
                    ->label('الباقة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof MarketingPackageCode) {
                            return $state->label();
                        }

                        return MarketingPackageCode::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof MarketingPackageCode) {
                            return $state->color();
                        }

                        return MarketingPackageCode::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('upfront_amount')
                    ->label('القيمة')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof MarketingOrderStatus) {
                            return $state->label();
                        }

                        return MarketingOrderStatus::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof MarketingOrderStatus) {
                            return $state->color();
                        }

                        return MarketingOrderStatus::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('assignedAdmin.name')
                    ->label('المسؤول')
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('package_code')
                    ->label('الباقة')
                    ->options(MarketingPackageCode::options()),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(MarketingOrderStatus::options()),
            ])
            ->recordActions([
                Action::make('advance_status')
                    ->label('تحديث المرحلة')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->form([
                        Select::make('status')
                            ->label('المرحلة الجديدة')
                            ->options(MarketingOrderStatus::options())
                            ->default(fn (MarketingPackageOrder $record): string => $record->status instanceof MarketingOrderStatus ? $record->status->value : (string) $record->status)
                            ->required(),
                        Textarea::make('notes')
                            ->label('ملاحظات التشغيل')
                            ->nullable(),
                    ])
                    ->action(function (MarketingPackageOrder $record, array $data): void {
                        app(MarketingOrderService::class)->updateStatus(
                            $record,
                            MarketingOrderStatus::from($data['status']),
                            auth('admin')->id(),
                            $data['notes'] ?? null
                        );
                        FilamentNotification::make()
                            ->title('تم تحديث مرحلة طلب التسويق بنجاح')
                            ->success()
                            ->send();
                    }),

                EditAction::make(),
            ]);
    }
}
