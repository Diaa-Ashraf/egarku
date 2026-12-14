<?php

declare(strict_types=1);

namespace App\Filament\Resources\Ads\Schemas;

use App\Enums\AvailabilityStatus;
use App\Enums\FinishingType;
use App\Enums\GenderPreference;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Models\Amenity;
use App\Models\Area;
use App\Models\Category;
use App\Models\Marketplace;
use App\Models\MarketplaceField;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                // ── المستخدم والسوق ───────────────────────────
                Section::make('بيانات أساسية')
                    ->columns(2)
                    ->components([

                        Select::make('user_id')
                            ->label('المستخدم')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('vendor_profile_id')
                            ->label('المعلن (اختياري)')
                            ->relationship('vendorProfile', 'display_name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('marketplace_id')
                            ->label('السوق')
                            ->options(Marketplace::where('is_active', true)->pluck('name', 'id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('category_id', null);
                                $set('amenities', []);
                            }),

                        Select::make('category_id')
                            ->label('الكاتيجوري')
                            ->options(fn ($get) => Category::where('marketplace_id', $get('marketplace_id'))
                                ->pluck('name', 'id')
                            )
                            ->required()
                            ->live(),

                        Select::make('area_id')
                            ->label('المنطقة')
                            ->options(
                                Area::with('city')
                                    ->get()
                                    ->mapWithKeys(fn ($area) => [$area->id => "{$area->city->name} — {$area->name}"])
                            )
                            ->required()
                            ->searchable(),
                    ]),

                // ── تفاصيل الإعلان ───────────────────────────
                Section::make('تفاصيل الإعلان')
                    ->columns(2)
                    ->components([

                        TextInput::make('title')
                            ->label('العنوان')
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('price')
                            ->label('السعر')
                            ->numeric()
                            ->prefix('ج.م')
                            ->required(),

                        Select::make('price_unit')
                            ->label('وحدة السعر')
                            ->options([
                                'daily' => 'يومي',
                                'weekly' => 'أسبوعي',
                                'monthly' => 'شهري',
                                'yearly' => 'سنوي',
                            ])
                            ->nullable(),

                        \Filament\Forms\Components\DatePicker::make('available_from')
                            ->label('متاح من')
                            ->nullable(),

                        \Filament\Forms\Components\DatePicker::make('available_to')
                            ->label('متاح حتى')
                            ->nullable(),

                        Textarea::make('description')
                            ->label('الوصف')
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('virtual_tour_url')
                            ->label('رابط الجولة الافتراضية 360° (اختياري)')
                            ->type('url')
                            ->rules(['url:https'])
                            ->maxLength(500)
                            ->validationMessages([
                                'url' => 'رابط الجولة الافتراضية يجب أن يبدأ بـ https:// ويكون صحيحاً',
                                'max' => 'رابط الجولة الافتراضية يجب ألا يتجاوز 500 حرف',
                            ])
                            ->placeholder('https://my.matterport.com/show/...')
                            ->helperText('يدعم روابط HTTPS من Matterport أو Kuula أو أي جولة افتراضية آمنة')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),

                // ── الصور ─────────────────────────────────────
                Section::make('الصور')
                    ->components([
                        FileUpload::make('images')
                            ->label('صور الإعلان')
                            ->image()
                            ->multiple()
                            ->maxFiles(10)
                            ->disk('public')
                            ->directory('ads')
                            ->reorderable()
                            ->helperText('الصورة الأولى ستكون الصورة الرئيسية — الحد الأقصى 10 صور'),
                    ]),

                // ── المميزات (Amenities) ───────────────────────
                Section::make('المميزات')
                    ->components([
                        CheckboxList::make('amenities')
                            ->label('')
                            ->relationship('amenities', 'name')
                            ->options(fn ($get) => Amenity::where('marketplace_id', $get('marketplace_id'))
                                ->pluck('name', 'id')
                                ->toArray()
                            )
                            ->columns(3)
                            ->gridDirection('row'),
                    ]),

                // ── الفيلدات الديناميكية ───────────────────────
                Section::make('بيانات إضافية')
                    ->components([
                        Repeater::make('fieldValues')
                            ->label('')
                            ->relationship('fieldValues')
                            ->schema([
                                Select::make('field_id')
                                    ->label('الفيلد')
                                    ->options(fn ($get) => MarketplaceField::where('marketplace_id',
                                        $get('../../marketplace_id')
                                    )->pluck('name', 'id')
                                    )
                                    ->required()
                                    ->live(),

                                TextInput::make('value')
                                    ->label('القيمة')
                                    ->required(),
                            ])
                            ->columns(2)
                            ->addActionLabel('+ إضافة فيلد')
                            ->defaultItems(0),
                    ]),

                // ── الحالة ────────────────────────────────────
                Section::make('الحالة')
                    ->columns(2)
                    ->components([

                        Select::make('status')
                            ->label('الحالة')
                            ->options([
                                'pending' => 'انتظار',
                                'active' => 'نشط',
                                'rejected' => 'مرفوض',
                                'expired' => 'منتهي',
                            ])
                            ->default('pending')
                            ->required()
                            ->live(),

                        TextInput::make('rejection_reason')
                            ->label('سبب الرفض')
                            ->visible(fn ($get) => $get('status') === 'rejected')
                            ->columnSpanFull(),

                        DateTimePicker::make('expires_at')
                            ->label('تاريخ الانتهاء')
                            ->default(now()->addDays(90)),
                    ]),

                // ── التمييز ───────────────────────────────────
                Section::make('التمييز')
                    ->columns(2)
                    ->components([

                        Toggle::make('is_featured')
                            ->label('مميز')
                            ->live(),

                        DateTimePicker::make('featured_until')
                            ->label('مميز حتى')
                            ->visible(fn ($get) => $get('is_featured')),

                        Toggle::make('is_for_expats')
                            ->label('للمغتربين'),

                        Toggle::make('is_for_students')
                            ->label('لسكن الطلاب')
                            ->helperText('تفعيل هذا الخيار يجعل الإعلان يظهر في فلاتر وقسم سكن الطلاب'),
                    ]),

                // ── الموقع ────────────────────────────────────
                Section::make('الموقع (اختياري)')
                    ->columns(2)
                    ->collapsed()
                    ->components([

                        TextInput::make('address')
                            ->label('العنوان النصي')
                            ->columnSpanFull(),

                        TextInput::make('latitude')
                            ->label('خط العرض')
                            ->numeric()
                            ->placeholder('30.0626'),

                        TextInput::make('longitude')
                            ->label('خط الطول')
                            ->numeric()
                            ->placeholder('31.3497'),
                    ]),

                Section::make('إيجار بالغرفة / السرير (سوق الغرف)')
                    ->description('فعّل هذا الخيار لنشر الإعلان مباشرة في سوق الغرف وتلقي طلبات الاستئجار.')
                    ->columns(2)
                    ->components([
                        Toggle::make('is_room_rental')
                            ->label('نشر كإيجار بالغرفة / السرير')
                            ->default(false)
                            ->live()
                            ->columnSpanFull(),

                        Select::make('room_type')
                            ->label('نوع الغرفة')
                            ->options(
                                collect(RoomType::cases())
                                    ->mapWithKeys(fn (RoomType $case): array => [$case->value => $case->label()])
                                    ->all()
                            )
                            ->default(RoomType::PrivateRoom->value)
                            ->required(fn (Get $get): bool => (bool) $get('is_room_rental'))
                            ->visible(fn (Get $get): bool => (bool) $get('is_room_rental')),

                        TextInput::make('bed_count')
                            ->label('عدد الأسرّة')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(10)
                            ->default(1)
                            ->required(fn (Get $get): bool => (bool) $get('is_room_rental'))
                            ->visible(fn (Get $get): bool => (bool) $get('is_room_rental')),

                        Select::make('gender_preference')
                            ->label('الفئة المفضلة')
                            ->options(
                                collect(GenderPreference::cases())
                                    ->mapWithKeys(fn (GenderPreference $case): array => [$case->value => $case->label()])
                                    ->all()
                            )
                            ->default(GenderPreference::Any->value)
                            ->required(fn (Get $get): bool => (bool) $get('is_room_rental'))
                            ->visible(fn (Get $get): bool => (bool) $get('is_room_rental')),

                        Toggle::make('utilities_included')
                            ->label('شامل المرافق (كهرباء / مياه / إنترنت)')
                            ->default(true)
                            ->visible(fn (Get $get): bool => (bool) $get('is_room_rental')),
                    ]),

                Section::make('مواصفات الوحدة والفلترة الذكية')
                    ->columns(3)
                    ->collapsed()
                    ->components([
                        Select::make('availability_status')
                            ->label('حالة التوفر')
                            ->options(AvailabilityStatus::options())
                            ->default(AvailabilityStatus::Available->value)
                            ->required(),

                        Select::make('property_type')
                            ->label('نوع العقار')
                            ->options(PropertyType::options())
                            ->nullable(),

                        Select::make('finishing_type')
                            ->label('التشطيب')
                            ->options(FinishingType::options())
                            ->nullable(),

                        TextInput::make('bedrooms_count')
                            ->label('عدد الغرف')
                            ->numeric()
                            ->minValue(0),

                        TextInput::make('bathrooms_count')
                            ->label('عدد الحمامات')
                            ->numeric()
                            ->minValue(0),

                        TextInput::make('area_sqm')
                            ->label('المساحة (م2)')
                            ->numeric()
                            ->minValue(1),

                        TextInput::make('min_rental_months')
                            ->label('الحد الأدنى للإيجار (شهور)')
                            ->numeric()
                            ->minValue(1),

                        TextInput::make('weekly_price')
                            ->label('السعر الأسبوعي (ج.م)')
                            ->numeric()
                            ->prefix('ج.م'),

                        TextInput::make('share_slug')
                            ->label('رابط المشاركة المختصر')
                            ->disabled()
                            ->dehydrated(false),

                        Toggle::make('is_furnished')
                            ->label('مفروشة'),

                        Toggle::make('pets_allowed')
                            ->label('يسمح بالحيوانات الأليفة'),

                        Toggle::make('has_parking')
                            ->label('موقف سيارة'),

                        Toggle::make('is_b2b_ready')
                            ->label('جاهز لسكن الشركات (B2B)'),

                        Toggle::make('ownership_verified')
                            ->label('ملكية موثّقة (مالك مباشر)'),
                    ]),
            ]);
    }
}
