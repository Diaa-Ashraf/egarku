<?php

namespace App\Filament\Resources\Plans\Schemas;

use App\Enums\PlanTargetAudience;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('بيانات الباقة')
                    ->columns(2)
                    ->components([

                        TextInput::make('name')
                            ->label('اسم الباقة')
                            ->required()
                            ->helperText('مثال: باقة المالك المباشر'),

                        TextInput::make('slug')
                            ->label('المعرّف المختصر (Slug)')
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->nullable(),

                        Select::make('target_audience')
                            ->label('الفئة المستهدفة')
                            ->options(PlanTargetAudience::options())
                            ->default(PlanTargetAudience::All->value)
                            ->required(),

                        TextInput::make('price')
                            ->label('السعر (ج.م)')
                            ->numeric()
                            ->prefix('ج.م')
                            ->default(0)
                            ->required(),

                        TextInput::make('duration_days')
                            ->label('المدة (أيام)')
                            ->numeric()
                            ->default(30)
                            ->required(),

                        TextInput::make('sort_order')
                            ->label('الترتيب')
                            ->numeric()
                            ->default(0),

                        TextInput::make('ad_limit')
                            ->label('حد الإعلانات')
                            ->numeric()
                            ->default(3)
                            ->helperText('-1 = مفتوح')
                            ->required(),

                        TextInput::make('featured_limit')
                            ->label('حد الإعلانات المميزة')
                            ->numeric()
                            ->default(0)
                            ->helperText('-1 = مفتوح')
                            ->required(),

                    ]),

                Section::make('المميزات')
                    ->columns(2)
                    ->components([

                        Toggle::make('has_banner')
                            ->label('بانر إعلاني'),

                        Toggle::make('has_analytics')
                            ->label('إحصائيات تفصيلية'),

                        Toggle::make('has_support')
                            ->label('دعم فني مميز'),

                        Toggle::make('includes_verified_badge')
                            ->label('تتضمن شارة المعلن الموثق'),

                        Toggle::make('includes_owner_badge')
                            ->label('تتضمن شارة مالك وليس وسيط'),

                        Toggle::make('has_single_player_pro')
                            ->label('وضع اللاعب الفردي الاحترافي'),

                        TextInput::make('matching_leads_limit')
                            ->label('حد طلبات التطابق الشهرية')
                            ->numeric()
                            ->default(0)
                            ->helperText('-1 = مفتوح'),

                        TextInput::make('marketing_boost_credits')
                            ->label('رصيد باقات التسويق')
                            ->numeric()
                            ->default(0),

                        TextInput::make('priority_matching_boost')
                            ->label('نقاط أولوية التطابق')
                            ->numeric()
                            ->default(0),

                        Toggle::make('is_active')
                            ->label('نشطة')
                            ->default(true),

                        TagsInput::make('features_json')
                            ->label('قائمة المزايا التسويقية')
                            ->placeholder('أضف ميزة واضغط Enter')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
