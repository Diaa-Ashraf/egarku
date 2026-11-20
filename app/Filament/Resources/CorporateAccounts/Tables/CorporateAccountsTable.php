<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateAccounts\Tables;

use App\Enums\CorporateAccountStatus;
use App\Models\CorporateAccount;
use App\Services\B2bHousingService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CorporateAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('company_name')
                    ->label('اسم الشركة')
                    ->searchable(),
                TextColumn::make('contact_person')
                    ->label('المسؤول')
                    ->searchable(),
                TextColumn::make('contact_phone')
                    ->label('الهاتف'),
                TextColumn::make('payment_terms_days')
                    ->label('مهلة السداد (أيام)'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof CorporateAccountStatus ? $state->label() : (CorporateAccountStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn ($state): string => ($state instanceof CorporateAccountStatus ? $state : CorporateAccountStatus::tryFrom((string) $state))?->color() ?? 'gray'),
                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(static fn (): array => collect(CorporateAccountStatus::cases())
                        ->mapWithKeys(static fn (CorporateAccountStatus $s): array => [$s->value => $s->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('تفعيل الشركة')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (CorporateAccount $record): bool => $record->status !== CorporateAccountStatus::Active)
                    ->form([
                        TextInput::make('credit_limit')
                            ->label('الحد الائتماني (جنيه)')
                            ->numeric()
                            ->default(0),
                    ])
                    ->action(function (CorporateAccount $record, array $data): void {
                        app(B2bHousingService::class)->verifyCompany(
                            accountId: (int) $record->id,
                            adminId: auth('admin')->id() ? (int) auth('admin')->id() : null,
                            creditLimit: (float) ($data['credit_limit'] ?? 0)
                        );

                        FilamentNotification::make()
                            ->title('تم توثيق وتفعيل الشركة')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
