<?php

namespace App\Filament\Resources\Transactions\Tables;

use App\Helpers\StorageUrlHelper;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Transaction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                // vendorProfile.display_name من الـ eager loading
                TextColumn::make('vendorProfile.display_name')
                    ->label('المعلن')
                    ->searchable(),

                TextColumn::make('plan.name')
                    ->label('الباقة')
                    ->placeholder('-'),

                TextColumn::make('amount')
                    ->label('المبلغ')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'subscription' => 'primary',
                        'featured' => 'warning',
                        'banner' => 'info',
                        'featured_partner' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'subscription' => 'باقة',
                        'featured' => 'تمييز',
                        'banner' => 'بانر',
                        'featured_partner' => 'شريك مميز',
                        default => $state,
                    }),

                TextColumn::make('method')
                    ->label('الوسيلة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'vodafone_cash' => 'فودافون كاش',
                        'instapay' => 'إنستاباي',
                        'fawry' => 'فوري',
                        'cash' => 'كاش',
                        'paymob' => 'Paymob',
                        default => $state,
                    }),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                        'refunded' => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'انتظار',
                        'completed' => 'مكتملة',
                        'failed' => 'فشلت',
                        'refunded' => 'مستردة',
                        default => $state,
                    }),

                TextColumn::make('reference')
                    ->label('رقم المرجع')
                    ->searchable()
                    ->placeholder('-'),

                ImageColumn::make('proof_image')
                    ->label('إيصال التحويل')
                    ->disk('public')
                    ->square()
                    ->url(
                        fn (Transaction $record): ?string => $record->proof_image ? StorageUrlHelper::url($record->proof_image) : null,
                        shouldOpenInNewTab: true
                    )
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'pending' => 'انتظار',
                        'completed' => 'مكتملة',
                        'failed' => 'فشلت',
                        'refunded' => 'مستردة',
                    ]),

                SelectFilter::make('type')
                    ->label('النوع')
                    ->options([
                        'subscription' => 'باقة',
                        'featured' => 'تمييز',
                        'banner' => 'بانر',
                        'featured_partner' => 'شريك مميز',
                    ]),

                SelectFilter::make('method')
                    ->label('الوسيلة')
                    ->options([
                        'vodafone_cash' => 'فودافون كاش',
                        'instapay' => 'إنستاباي',
                        'fawry' => 'فوري',
                        'cash' => 'كاش',
                        'paymob' => 'Paymob',
                    ]),
            ])
            ->recordActions([
                // تأكيد الدفع اليدوي وتفعيل الخدمة المرتبطة بالمعاملة
                Action::make('confirm')
                    ->label('تأكيد الدفع')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Transaction $r) => $r->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Transaction $record): void {
                        try {
                            app(PaymentServiceInterface::class)->confirmManual((int) $record->id);
                            FilamentNotification::make()->title('تم تأكيد الدفع وتفعيل الخدمة')->success()->send();
                        } catch (Throwable $e) {
                            FilamentNotification::make()->title($e->getMessage() ?: 'تعذر تأكيد المعاملة')->danger()->send();
                        }
                    }),

                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }
}
