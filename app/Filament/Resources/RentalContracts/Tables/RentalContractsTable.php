<?php

declare(strict_types=1);

namespace App\Filament\Resources\RentalContracts\Tables;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Models\RentalContract;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class RentalContractsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('contract_number')
                    ->label('رقم العقد')
                    ->searchable()
                    ->weight('medium'),

                TextColumn::make('contract_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof ContractType) {
                            return $state->label();
                        }

                        return ContractType::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof ContractType) {
                            return $state->color();
                        }

                        return ContractType::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('landlord.name')
                    ->label('المالك')
                    ->searchable(),

                TextColumn::make('tenant.name')
                    ->label('المستأجر')
                    ->searchable(),

                TextColumn::make('rent_amount')
                    ->label('الإيجار')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof ContractStatus) {
                            return $state->label();
                        }

                        return ContractStatus::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof ContractStatus) {
                            return $state->color();
                        }

                        return ContractStatus::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('start_date')
                    ->label('البداية')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('النهاية')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('payments_count')
                    ->label('الدفعات')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('contract_type')
                    ->label('نوع العقد')
                    ->options(ContractType::options()),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(ContractStatus::options()),

                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('change_status')
                    ->label('تغيير الحالة')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->form([
                        Select::make('status')
                            ->label('حالة العقد')
                            ->options(ContractStatus::options())
                            ->default(fn (RentalContract $record): string => $record->status instanceof ContractStatus ? $record->status->value : (string) $record->status)
                            ->required(),
                    ])
                    ->action(function (RentalContract $record, array $data): void {
                        $record->update(['status' => $data['status']]);

                        FilamentNotification::make()
                            ->title('تم تحديث حالة العقد بنجاح')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
