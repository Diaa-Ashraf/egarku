<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoomApplications\Tables;

use App\Enums\ContractPaymentStatus;
use App\Enums\RoomApplicationStatus;
use App\Models\RoomApplication;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RoomApplicationsTable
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
                    ->label('الإعلان / الغرفة')
                    ->searchable()
                    ->limit(35),
                TextColumn::make('applicant.name')
                    ->label('المتقدم')
                    ->searchable(),
                TextColumn::make('compatibility_score')
                    ->label('نسبة التوافق')
                    ->suffix('%')
                    ->badge()
                    ->color(fn ($state): string => (int) $state >= 80 ? 'success' : ((int) $state >= 50 ? 'warning' : 'danger'))
                    ->sortable(),
                TextColumn::make('move_in_date')
                    ->label('تاريخ الانتقال')
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('stay_months')
                    ->label('المدة (أشهر)')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof RoomApplicationStatus ? $state->label() : (RoomApplicationStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn ($state): string => match ($state instanceof RoomApplicationStatus ? $state : RoomApplicationStatus::tryFrom((string) $state)) {
                        RoomApplicationStatus::Pending => 'warning',
                        RoomApplicationStatus::Accepted, RoomApplicationStatus::Contracted => 'success',
                        RoomApplicationStatus::Rejected, RoomApplicationStatus::Withdrawn => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('contract.contract_number')
                    ->label('رقم العقد')
                    ->placeholder('-'),
                TextColumn::make('payment_status_label')
                    ->label('حالة السداد')
                    ->state(static function (RoomApplication $record): string {
                        $payments = $record->contract?->payments;
                        if (! $payments || $payments->isEmpty()) {
                            return '-';
                        }

                        if ($payments->every(static fn ($p): bool => $p->status === ContractPaymentStatus::Paid)) {
                            return 'مدفوعة';
                        }

                        if ($payments->contains(static fn ($p): bool => $p->status !== ContractPaymentStatus::Paid && $p->transaction?->status === 'pending')) {
                            return 'قيد مراجعة الإيصال';
                        }

                        return 'غير مسددة';
                    })
                    ->badge()
                    ->color(static fn (string $state): string => match ($state) {
                        'مدفوعة' => 'success',
                        'قيد مراجعة الإيصال' => 'warning',
                        'غير مسددة' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('تاريخ الطلب')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(static fn (): array => collect(RoomApplicationStatus::cases())
                        ->mapWithKeys(static fn (RoomApplicationStatus $s): array => [$s->value => $s->label()])
                        ->all()),
            ]);
    }
}
