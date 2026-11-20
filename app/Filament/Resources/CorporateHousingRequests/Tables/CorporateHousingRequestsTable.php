<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporateHousingRequests\Tables;

use App\Enums\CorporateBillingCycle;
use App\Enums\CorporateRequestStatus;
use App\Models\Ad;
use App\Models\CorporateHousingRequest;
use App\Services\B2bHousingService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CorporateHousingRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('request_number')
                    ->label('رقم الطلب')
                    ->searchable(),
                TextColumn::make('corporateAccount.company_name')
                    ->label('الشركة')
                    ->searchable(),
                TextColumn::make('title')
                    ->label('العنوان')
                    ->limit(35),
                TextColumn::make('units_needed')
                    ->label('الوحدات'),
                TextColumn::make('billing_cycle')
                    ->label('الفوترة')
                    ->formatStateUsing(fn ($state): string => $state instanceof CorporateBillingCycle ? $state->label() : (CorporateBillingCycle::tryFrom((string) $state)?->label() ?? (string) $state)),
                TextColumn::make('move_in_date')
                    ->label('تاريخ الانتقال')
                    ->date('Y-m-d'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof CorporateRequestStatus ? $state->label() : (CorporateRequestStatus::tryFrom((string) $state)?->label() ?? (string) $state))
                    ->color(fn ($state): string => ($state instanceof CorporateRequestStatus ? $state : CorporateRequestStatus::tryFrom((string) $state))?->color() ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(static fn (): array => collect(CorporateRequestStatus::cases())
                        ->mapWithKeys(static fn (CorporateRequestStatus $s): array => [$s->value => $s->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('allocate')
                    ->label('تخصيص وحدة')
                    ->icon('heroicon-o-home')
                    ->color('primary')
                    ->form([
                        Select::make('ad_id')
                            ->label('الوحدة / الإعلان')
                            ->options(static fn (): array => Ad::query()->where('status', 'active')->limit(100)->pluck('title', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('rate_amount')
                            ->label('قيمة الإيجار للدورة')
                            ->numeric()
                            ->required(),
                        TextInput::make('occupant_name')
                            ->label('اسم الموظف / المقيم')
                            ->maxLength(120),
                    ])
                    ->action(function (CorporateHousingRequest $record, array $data): void {
                        app(B2bHousingService::class)->allocateUnit(
                            requestId: (int) $record->id,
                            adId: (int) $data['ad_id'],
                            data: $data,
                            adminId: auth('admin')->id() ? (int) auth('admin')->id() : null
                        );

                        FilamentNotification::make()
                            ->title('تم تخصيص الوحدة وإصدار العقد بنجاح')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
