<?php

declare(strict_types=1);

namespace App\Filament\Resources\RentalContracts\Schemas;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class RentalContractForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات العقد الأساسية')
                    ->columns(2)
                    ->components([
                        TextInput::make('contract_number')
                            ->label('رقم العقد')
                            ->maxLength(40)
                            ->disabledOn('edit')
                            ->helperText('يُنشأ تلقائياً إذا تُرك فارغاً'),

                        Select::make('contract_type')
                            ->label('نوع العقد')
                            ->options(ContractType::options())
                            ->default(ContractType::Standard->value)
                            ->required(),

                        Select::make('status')
                            ->label('حالة العقد')
                            ->options(ContractStatus::options())
                            ->default(ContractStatus::Draft->value)
                            ->required(),

                        Select::make('ad_id')
                            ->label('الوحدة / الإعلان')
                            ->relationship('ad', 'title', fn (Builder $query): Builder => $query->withTrashed())
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('landlord_id')
                            ->label('المالك / المؤجر')
                            ->relationship('landlord', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('tenant_id')
                            ->label('المستأجر')
                            ->relationship('tenant', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),

                Section::make('القيمة المالية والمدة')
                    ->columns(3)
                    ->components([
                        Select::make('billing_cycle')
                            ->label('دورة الدفع')
                            ->options([
                                'weekly' => 'أسبوعي',
                                'monthly' => 'شهري',
                                'lump_sum' => 'دفعة واحدة',
                            ])
                            ->default('monthly')
                            ->required(),

                        TextInput::make('rent_amount')
                            ->label('قيمة الإيجار')
                            ->numeric()
                            ->step('0.01')
                            ->inputMode('decimal')
                            ->prefix('ج.م')
                            ->required(),

                        TextInput::make('deposit_amount')
                            ->label('مبلغ التأمين')
                            ->numeric()
                            ->step('0.01')
                            ->inputMode('decimal')
                            ->prefix('ج.م')
                            ->default(0),

                        TextInput::make('platform_fee_amount')
                            ->label('رسوم المنصة')
                            ->numeric()
                            ->step('0.01')
                            ->inputMode('decimal')
                            ->prefix('ج.م')
                            ->default(0),

                        DatePicker::make('start_date')
                            ->label('تاريخ البدء')
                            ->required(),

                        DatePicker::make('end_date')
                            ->label('تاريخ الانتهاء')
                            ->required(),
                    ]),
            ]);
    }
}
