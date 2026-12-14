<?php

namespace App\Filament\Resources\Plans\Tables;

use App\Enums\PlanTargetAudience;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('الاسم'),

                TextColumn::make('target_audience')
                    ->label('الفئة المستهدفة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof PlanTargetAudience) {
                            return $state->label();
                        }

                        return PlanTargetAudience::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof PlanTargetAudience) {
                            return $state->color();
                        }

                        return PlanTargetAudience::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('price')
                    ->label('السعر')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('duration_days')
                    ->label('المدة')
                    ->suffix(' يوم'),

                TextColumn::make('ad_limit')
                    ->label('حد الإعلانات')
                    ->formatStateUsing(fn ($state) => $state === -1 ? 'مفتوح' : $state),

                TextColumn::make('featured_limit')
                    ->label('حد المميزة')
                    ->formatStateUsing(fn ($state) => $state === -1 ? 'مفتوح' : $state),

                IconColumn::make('has_banner')
                    ->label('بانر')
                    ->boolean(),

                IconColumn::make('has_analytics')
                    ->label('إحصائيات')
                    ->boolean(),

                IconColumn::make('has_support')
                    ->label('دعم')
                    ->boolean(),

                IconColumn::make('includes_owner_badge')
                    ->label('شارة مالك')
                    ->boolean(),

                TextColumn::make('matching_leads_limit')
                    ->label('حد التطابق')
                    ->formatStateUsing(fn ($state) => (int) $state === -1 ? 'مفتوح' : $state),

                TextColumn::make('subscriptions_count')
                    ->label('المشتركين')
                    ->counts('subscriptions'),

                IconColumn::make('is_active')
                    ->label('نشطة')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('تعديل')
                    ->after(fn () => Cache::forget('plans_all')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('حذف المحدد')
                        ->after(fn () => Cache::forget('plans_all')),
                ]),
            ]);
    }
}
