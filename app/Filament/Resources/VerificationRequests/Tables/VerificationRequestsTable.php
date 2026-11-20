<?php

declare(strict_types=1);

namespace App\Filament\Resources\VerificationRequests\Tables;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VerificationRequestsTable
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
                    ->label('المستخدم')
                    ->searchable(),

                TextColumn::make('vendorProfile.display_name')
                    ->label('الاسم التجاري')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('verification_type')
                    ->label('نوع التوثيق')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof VerificationType) {
                            return $state->label();
                        }

                        return VerificationType::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof VerificationType) {
                            return $state->color();
                        }

                        return VerificationType::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('ad.title')
                    ->label('الإعلان المرتبط')
                    ->limit(30)
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof VerificationStatus) {
                            return $state->label();
                        }

                        return VerificationStatus::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof VerificationStatus) {
                            return $state->color();
                        }

                        return VerificationStatus::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('reviewer.name')
                    ->label('المراجع')
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('تاريخ الطلب')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('verification_type')
                    ->label('نوع التوثيق')
                    ->options(VerificationType::options()),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(VerificationStatus::options()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('قبول')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (VerificationRequest $record): bool => $record->status === VerificationStatus::Pending)
                    ->requiresConfirmation()
                    ->action(function (VerificationRequest $record): void {
                        app(VerificationService::class)->approve($record, auth('admin')->id());
                        FilamentNotification::make()
                            ->title('تم قبول طلب التوثيق وتحديث حالة الحساب')
                            ->success()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('رفض')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (VerificationRequest $record): bool => $record->status === VerificationStatus::Pending)
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('سبب الرفض')
                            ->required(),
                    ])
                    ->action(function (VerificationRequest $record, array $data): void {
                        app(VerificationService::class)->reject($record, $data['rejection_reason'], auth('admin')->id());
                        FilamentNotification::make()
                            ->title('تم رفض طلب التوثيق')
                            ->danger()
                            ->send();
                    }),

                EditAction::make(),
            ]);
    }
}
