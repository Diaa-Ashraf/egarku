<?php

declare(strict_types=1);

namespace App\Filament\Resources\MarketingPackageOrders\Schemas;

use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MarketingPackageOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات طلب باقة التسويق')
                    ->columns(2)
                    ->components([
                        TextInput::make('order_number')
                            ->label('رقم الطلب')
                            ->disabled(),

                        Select::make('package_code')
                            ->label('الباقة')
                            ->options(MarketingPackageCode::options())
                            ->disabled(),

                        Select::make('ad_id')
                            ->label('الوحدة / الإعلان')
                            ->relationship('ad', 'title')
                            ->disabled(),

                        Select::make('user_id')
                            ->label('المالك / العميل')
                            ->relationship('user', 'name')
                            ->disabled(),

                        TextInput::make('upfront_amount')
                            ->label('المبلغ المدفوع مقدماً (ج.م)')
                            ->numeric()
                            ->prefix('ج.م')
                            ->disabled(),

                        TextInput::make('success_fee_pct')
                            ->label('نسبة رسوم النجاح (%)')
                            ->numeric()
                            ->suffix('%')
                            ->disabled(),

                        TagsInput::make('addons')
                            ->label('الإضافات المطلوبة')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('المتابعة والتشغيل')
                    ->columns(2)
                    ->components([
                        Select::make('status')
                            ->label('حالة الطلب')
                            ->options(MarketingOrderStatus::options())
                            ->required(),

                        Select::make('assigned_admin_id')
                            ->label('المسؤول عن التنفيذ')
                            ->relationship('assignedAdmin', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        DateTimePicker::make('sla_starts_at')
                            ->label('بداية مهلة الـ SLA')
                            ->nullable(),

                        DateTimePicker::make('sla_deadline_at')
                            ->label('الموعد النهائي للـ SLA')
                            ->nullable(),

                        Textarea::make('notes')
                            ->label('ملاحظات التشغيل')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
