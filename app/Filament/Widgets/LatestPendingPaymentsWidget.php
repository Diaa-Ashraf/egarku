<?php

namespace App\Filament\Widgets;

use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Transaction;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Throwable;

class LatestPendingPaymentsWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('مدفوعات بانتظار التأكيد')
            ->query(
                Transaction::query()
                    ->with(['vendorProfile', 'plan'])
                    ->where('status', 'pending')
                    ->latest()
            )
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->limit(10))
            ->columns([
                TextColumn::make('vendorProfile.display_name')->label('المعلن'),
                TextColumn::make('plan.name')->label('الباقة')->placeholder('-'),
                TextColumn::make('amount')->label('المبلغ')->money('EGP'),
                TextColumn::make('method')->label('الوسيلة')->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'vodafone_cash' => 'فودافون كاش',
                        'instapay' => 'إنستاباي',
                        'fawry' => 'فوري',
                        'cash' => 'كاش',
                        default => $state,
                    }),
                TextColumn::make('created_at')->label('التاريخ')->since(),
            ])
            ->actions([
                Action::make('confirm')
                    ->label('تأكيد')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Transaction $record): void {
                        try {
                            app(PaymentServiceInterface::class)->confirmManual((int) $record->id);
                            FilamentNotification::make()->title('تم تأكيد الدفع وتفعيل الخدمة')->success()->send();
                        } catch (Throwable $e) {
                            FilamentNotification::make()->title($e->getMessage() ?: 'تعذر تأكيد المعاملة')->danger()->send();
                        }
                    }),
            ])
            ->emptyStateHeading('لا يوجد مدفوعات بانتظار التأكيد');
    }
}
