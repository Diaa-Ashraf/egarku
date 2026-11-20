<?php

declare(strict_types=1);

namespace App\Filament\Resources\VerificationRequests\Schemas;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VerificationRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات طلب التوثيق')
                    ->columns(2)
                    ->components([
                        Select::make('user_id')
                            ->label('المستخدم')
                            ->relationship('user', 'name')
                            ->disabled(),

                        Select::make('vendor_profile_id')
                            ->label('ملف المعلن')
                            ->relationship('vendorProfile', 'display_name')
                            ->disabled(),

                        Select::make('ad_id')
                            ->label('الإعلان المرتبط')
                            ->relationship('ad', 'title')
                            ->disabled(),

                        Select::make('verification_type')
                            ->label('نوع التوثيق')
                            ->options(VerificationType::options())
                            ->disabled(),

                        Textarea::make('notes')
                            ->label('ملاحظات المعلن')
                            ->disabled()
                            ->columnSpanFull(),

                        FileUpload::make('documents')
                            ->label('مستندات التوثيق المرفقة')
                            ->disk('public')
                            ->directory('verifications')
                            ->multiple()
                            ->openable()
                            ->downloadable()
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('المراجعة والقرار')
                    ->columns(2)
                    ->components([
                        Select::make('status')
                            ->label('الحالة')
                            ->options(VerificationStatus::options())
                            ->required()
                            ->live(),

                        DateTimePicker::make('expires_at')
                            ->label('تاريخ انتهاء الصلاحية')
                            ->nullable(),

                        Textarea::make('rejection_reason')
                            ->label('سبب الرفض')
                            ->visible(fn ($get): bool => ($get('status')?->value ?? $get('status')) === VerificationStatus::Rejected->value)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
