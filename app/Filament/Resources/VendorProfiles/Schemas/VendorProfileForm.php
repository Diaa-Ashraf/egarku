<?php

namespace App\Filament\Resources\VendorProfiles\Schemas;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VendorProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('بيانات المعلن')
                    ->columns(2)
                    ->components([

                        Select::make('user_id')
                            ->label('المستخدم')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('marketplace_id')
                            ->label('السوق')
                            ->relationship('marketplace', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('vendor_type')
                            ->label('نوع المعلن')
                            ->options([
                                'individual' => 'فرد',
                                'company' => 'شركة',
                            ])
                            ->default('individual')
                            ->required(),

                        Select::make('advertiser_role')
                            ->label('صفة المعلن')
                            ->options(AdvertiserRole::options())
                            ->default(AdvertiserRole::Owner->value)
                            ->required(),

                        TextInput::make('display_name')
                            ->label('الاسم التجاري')
                            ->required(),

                        TextInput::make('company_name')
                            ->label('اسم الشركة'),

                        TextInput::make('work_phone')
                            ->label('هاتف العمل')
                            ->tel(),

                        TextInput::make('whatsapp')
                            ->label('واتساب'),

                        TextInput::make('website')
                            ->label('الموقع الإلكتروني')
                            ->url(),

                        Textarea::make('bio')
                            ->label('نبذة')
                            ->columnSpanFull(),
                    ]),

                Section::make('التوثيق')
                    ->columns(2)
                    ->components([

                        Select::make('verification_status')
                            ->label('حالة التوثيق')
                            ->options([
                                'pending' => 'انتظار',
                                'approved' => 'موثق',
                                'rejected' => 'مرفوض',
                            ])
                            ->default('pending')
                            ->required(),

                        Toggle::make('is_verified')
                            ->label('موثق رسمياً'),

                        Select::make('verification_level')
                            ->label('مستوى التوثيق')
                            ->options(VerificationLevel::options())
                            ->default(VerificationLevel::None->value)
                            ->required(),

                        Toggle::make('is_direct_owner_verified')
                            ->label('شارة مالك وليس وسيط'),

                        DateTimePicker::make('owner_verified_at')
                            ->label('تاريخ توثيق الملكية')
                            ->nullable(),

                        \Filament\Forms\Components\FileUpload::make('verification_doc')
                            ->label('وثيقة التوثيق (سجل تجاري / بطاقة هُوية)')
                            ->disk('public')
                            ->directory('verifications')
                            ->openable()
                            ->downloadable()
                            ->columnSpanFull(),

                        TextInput::make('avg_rating')
                            ->label('متوسط التقييم')
                            ->numeric()
                            ->disabled(),

                        TextInput::make('reviews_count')
                            ->label('عدد التقييمات')
                            ->numeric()
                            ->disabled(),
                    ]),
            ]);
    }
}
