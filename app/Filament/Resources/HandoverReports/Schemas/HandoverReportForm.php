<?php

declare(strict_types=1);

namespace App\Filament\Resources\HandoverReports\Schemas;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HandoverReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المحضر الموثق')
                    ->columns(2)
                    ->components([
                        TextInput::make('report_number')
                            ->label('رقم المحضر')
                            ->disabled(),

                        Select::make('report_type')
                            ->label('نوع المحضر')
                            ->options(HandoverReportType::options())
                            ->disabled(),

                        TextInput::make('property_title')
                            ->label('الوحدة')
                            ->disabled(),

                        TextInput::make('property_address')
                            ->label('العنوان')
                            ->disabled(),

                        TextInput::make('counterparty_name')
                            ->label('اسم الطرف الآخر')
                            ->disabled(),

                        TextInput::make('counterparty_phone')
                            ->label('موبايل الطرف الآخر')
                            ->disabled(),

                        DatePicker::make('inspection_date')
                            ->label('تاريخ المعاينة')
                            ->disabled(),

                        TextInput::make('keys_count')
                            ->label('عدد المفاتيح')
                            ->disabled(),

                        TextInput::make('verification_hash')
                            ->label('بصمة التوثيق (SHA-256)')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('متابعة وحالة المحضر')
                    ->columns(2)
                    ->components([
                        Select::make('status')
                            ->label('الحالة')
                            ->options(HandoverReportStatus::options())
                            ->required(),

                        Textarea::make('counterparty_notes')
                            ->label('ملاحظات الطرف الآخر / الإدارة')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
