<?php

declare(strict_types=1);

namespace App\Filament\Resources\UserCreditProfiles\Tables;

use App\Enums\CreditScoreEventType;
use App\Enums\CreditTier;
use App\Models\UserCreditProfile;
use App\Services\CreditScoreService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UserCreditProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('score', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('المستخدم')
                    ->searchable(),
                TextColumn::make('user.email')
                    ->label('البريد الإلكتروني')
                    ->searchable(),
                TextColumn::make('score')
                    ->label('النقاط')
                    ->badge()
                    ->color(fn ($state): string => (int) $state >= 780 ? 'success' : ((int) $state >= 680 ? 'warning' : 'gray'))
                    ->sortable(),
                TextColumn::make('tier')
                    ->label('الفئة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof CreditTier ? $state->label() : (CreditTier::tryFrom((string) $state)?->label() ?? (string) $state)),
                TextColumn::make('on_time_payments_count')
                    ->label('دفعات منتظمة')
                    ->sortable(),
                TextColumn::make('late_payments_count')
                    ->label('دفعات متأخرة')
                    ->sortable(),
                TextColumn::make('completed_contracts_count')
                    ->label('عقود مكتملة')
                    ->sortable(),
                TextColumn::make('fee_discount_pct')
                    ->label('خصم الرسوم')
                    ->suffix('%'),
                IconColumn::make('deposit_installments_eligible')
                    ->label('تقسيط التأمين')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('tier')
                    ->label('الفئة')
                    ->options(static fn (): array => collect(CreditTier::cases())
                        ->mapWithKeys(static fn (CreditTier $t): array => [$t->value => $t->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('adjust_score')
                    ->label('تعديل النقاط')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->form([
                        TextInput::make('delta')
                            ->label('التغيير (+ أو -)')
                            ->numeric()
                            ->required(),
                        TextInput::make('reason')
                            ->label('السبب')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (UserCreditProfile $record, array $data): void {
                        app(CreditScoreService::class)->recordEvent(
                            userId: (int) $record->user_id,
                            eventType: CreditScoreEventType::ManualAdjustment,
                            delta: (int) $data['delta'],
                            reason: (string) $data['reason'],
                            createdBy: auth('admin')->id() ? (int) auth('admin')->id() : null
                        );

                        FilamentNotification::make()
                            ->title('تم تحديث النقاط بنجاح')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
