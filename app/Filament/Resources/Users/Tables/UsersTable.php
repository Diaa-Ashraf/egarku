<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Services\AdReportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('avatar')
                    ->label('الصورة')
                    ->getStateUsing(fn ($record) => $record->avatar ? asset('storage/'.$record->avatar) : null)
                    ->circular(),

                TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('الموبايل')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('الإيميل')
                    ->searchable(),

                TextColumn::make('nationality')
                    ->label('الجنسية'),

                IconColumn::make('is_expat')
                    ->label('مغترب')
                    ->boolean(),

                TextColumn::make('is_banned')
                    ->label('حالة الحساب')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => (bool) $state ? 'محظور' : 'نشط')
                    ->color(fn (mixed $state): string => (bool) $state ? 'danger' : 'success'),

                TextColumn::make('ban_reason')
                    ->label('سبب الحظر')
                    ->limit(30)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ads_count')
                    ->label('الإعلانات')
                    ->counts('ads'),

                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_banned')
                    ->label('حالة الحساب')
                    ->trueLabel('محظور')
                    ->falseLabel('نشط'),

                TernaryFilter::make('is_expat')
                    ->label('مغترب'),

                TrashedFilter::make()->label('المحذوفات'),
            ])
            ->recordActions([
                Action::make('ban')
                    ->label('حظر الحساب')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (User $record): bool => ! $record->isBanned() && (auth('admin')->user()?->can('users.edit') || auth('admin')->user()?->can('reports.manage') || false))
                    ->form([
                        Textarea::make('ban_reason')
                            ->label('سبب الحظر')
                            ->maxLength(500)
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (User $record, array $data): void {
                        app(AdReportService::class)->banUser(
                            $record,
                            $data['ban_reason'] ?? null,
                            auth('admin')->id()
                        );
                        FilamentNotification::make()
                            ->title('تم حظر الحساب وإخفاء جميع إعلاناته')
                            ->danger()
                            ->send();
                    }),

                Action::make('unban')
                    ->label('رفع الحظر')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('سيتم إعادة تفعيل الحساب والسماح بتسجيل الدخول. الإعلانات المخفية أو المرفوضة سابقاً ستبقى مخفية حتى تتم مراجعتها يدوياً.')
                    ->visible(fn (User $record): bool => $record->isBanned() && (auth('admin')->user()?->can('users.edit') || auth('admin')->user()?->can('reports.manage') || false))
                    ->action(function (User $record): void {
                        app(AdReportService::class)->unbanUser($record, auth('admin')->id());
                        FilamentNotification::make()
                            ->title('تم رفع الحظر وإعادة تنشيط الحساب')
                            ->success()
                            ->send();
                    }),

                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                    ForceDeleteBulkAction::make()->label('حذف نهائي للمحدد'),
                    RestoreBulkAction::make()->label('استعادة المحدد'),
                ]),
            ]);
    }
}
