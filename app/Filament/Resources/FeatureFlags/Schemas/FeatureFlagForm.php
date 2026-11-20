<?php

declare(strict_types=1);

namespace App\Filament\Resources\FeatureFlags\Schemas;

use App\Enums\FeatureFlagStatus;
use App\Models\Area;
use App\Models\City;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FeatureFlagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الميزة')
                    ->columns(2)
                    ->components([
                        TextInput::make('key')
                            ->label('المعرّف البرمجي (Key)')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true)
                            ->disabledOn('edit'),

                        TextInput::make('name_ar')
                            ->label('الاسم بالعربية')
                            ->required()
                            ->maxLength(150),

                        Select::make('phase')
                            ->label('المرحلة')
                            ->options([
                                1 => 'المرحلة الأولى (إطلاق فوري)',
                                2 => 'المرحلة الثانية (منتجات متقدمة)',
                            ])
                            ->default(2)
                            ->required(),

                        Select::make('status')
                            ->label('حالة التفعيل')
                            ->options(FeatureFlagStatus::options())
                            ->default(FeatureFlagStatus::Off->value)
                            ->required()
                            ->live(),

                        Textarea::make('description_ar')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('نطاق التفعيل التجريبي (Pilot) والإعدادات')
                    ->columns(2)
                    ->components([
                        Select::make('allowed_city_ids')
                            ->label('المحافظات المسموحة (Pilot)')
                            ->multiple()
                            ->options(fn (): array => City::query()->orderBy('name')->pluck('name', 'id')->toArray())
                            ->searchable()
                            ->preload()
                            ->helperText('يُستخدم فقط عند اختيار وضع التشغيل التجريبي (Pilot)'),

                        Select::make('allowed_area_ids')
                            ->label('المناطق المسموحة (Pilot)')
                            ->multiple()
                            ->options(fn (): array => Area::query()
                                ->with('city:id,name')
                                ->get()
                                ->mapWithKeys(fn (Area $area): array => [
                                    $area->id => ($area->city?->name ? $area->city->name.' - ' : '').$area->name,
                                ])
                                ->toArray())
                            ->searchable()
                            ->preload()
                            ->helperText('اترك المحافظات والمناطق فارغة للسماح بالوضع التجريبي لكل المواقع'),

                        KeyValue::make('config')
                            ->label('إعدادات الميزة ونسب العمولات')
                            ->keyLabel('المفتاح')
                            ->valueLabel('القيمة')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
