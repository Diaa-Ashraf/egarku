<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateInvoices\Tables;

use App\Enums\CorporateInvoiceStatus;
use App\Models\CorporateInvoice;
use App\Services\B2bHousingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CorporateInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('رقم الفاتورة')
                    ->searchable(),
                TextColumn::make('corporateAccount.company_name')
                    ->label('الشركة')
                    ->searchable(),
                TextColumn::make('total_amount')
                    ->label('الإجمالي')
                    ->money('EGP'),
                TextColumn::make('paid_amount')
                    ->label('المدفوع')
                    ->money('EGP'),
                TextColumn::make('due_date')
                    ->label('تاريخ الاستحقاق')
                    ->date('Y-m-d'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof CorporateInvoiceStatus ? $state->label() : (CorporateInvoiceStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn ($state): string => ($state instanceof CorporateInvoiceStatus ? $state : CorporateInvoiceStatus::tryFrom((string) $state))?->color() ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(static fn (): array => collect(CorporateInvoiceStatus::cases())
                        ->mapWithKeys(static fn (CorporateInvoiceStatus $s): array => [$s->value => $s->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('mark_paid')
                    ->label('تأكيد السداد')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (CorporateInvoice $record): bool => $record->status !== CorporateInvoiceStatus::Paid)
                    ->action(function (CorporateInvoice $record): void {
                        app(B2bHousingService::class)->markInvoicePaid((int) $record->id);

                        FilamentNotification::make()
                            ->title('تم تأكيد سداد الفاتورة')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
