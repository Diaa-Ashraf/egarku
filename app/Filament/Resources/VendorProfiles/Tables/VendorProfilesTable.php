<?php

namespace App\Filament\Resources\VendorProfiles\Tables;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Models\UserNotification as Notification;
use App\Models\VendorProfile;
use App\Services\AdReportService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class VendorProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('المستخدم')->searchable(),
                TextColumn::make('user.is_banned')
                    ->label('حالة الحساب')
                    ->badge()
                    ->placeholder('غير متاح')
                    ->formatStateUsing(fn (mixed $state): ?string => $state === null ? null : ((bool) $state ? 'محظور' : 'نشط'))
                    ->color(fn (mixed $state): string => $state === null ? 'gray' : ((bool) $state ? 'danger' : 'success')),
                TextColumn::make('marketplace.name')->label('السوق')->badge(),
                TextColumn::make('display_name')->label('الاسم التجاري')->searchable(),

                TextColumn::make('vendor_type')
                    ->label('النوع')
                    ->badge()
                    ->color(fn ($state) => $state === 'company' ? 'primary' : 'gray')
                    ->formatStateUsing(fn ($state) => $state === 'company' ? 'شركة' : 'فرد'),

                TextColumn::make('advertiser_role')
                    ->label('الصفة')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof AdvertiserRole) {
                            return $state->label();
                        }

                        return AdvertiserRole::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof AdvertiserRole) {
                            return $state->color();
                        }

                        return AdvertiserRole::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                TextColumn::make('verification_status')
                    ->label('التوثيق')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'انتظار',
                        'approved' => 'موثق',
                        'rejected' => 'مرفوض',
                    }),

                IconColumn::make('is_verified')->label('موثق')->boolean(),

                IconColumn::make('is_direct_owner_verified')->label('مالك مباشر')->boolean(),

                TextColumn::make('verification_level')
                    ->label('مستوى التوثيق')
                    ->badge()
                    ->formatStateUsing(function (mixed $state): string {
                        if ($state instanceof VerificationLevel) {
                            return $state->label();
                        }

                        return VerificationLevel::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (mixed $state): string {
                        if ($state instanceof VerificationLevel) {
                            return $state->color();
                        }

                        return VerificationLevel::tryFrom((string) $state)?->color() ?? 'gray';
                    }),

                IconColumn::make('is_featured')
                    ->label('مميز')
                    ->boolean()
                    ->state(fn (VendorProfile $record) => $record->activeFeaturedPartner !== null),

                TextColumn::make('avg_rating')
                    ->label('التقييم')
                    ->formatStateUsing(fn ($state) => "⭐ {$state}")
                    ->sortable(),

                TextColumn::make('reviews_count')->label('التقييمات')->sortable(),

                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('marketplace_id')
                    ->label('السوق')
                    ->relationship('marketplace', 'name')
                    ->preload(),

                SelectFilter::make('verification_status')
                    ->label('التوثيق')
                    ->options([
                        'pending' => 'انتظار',
                        'approved' => 'موثق',
                        'rejected' => 'مرفوض',
                    ]),

                TernaryFilter::make('is_verified')->label('موثق رسمياً'),
                TernaryFilter::make('is_direct_owner_verified')->label('مالك وليس وسيط'),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('توثيق')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (VendorProfile $r) => $r->verification_status === 'pending')
                    ->action(function (VendorProfile $record) {

                        $record->update([
                            'verification_status' => 'approved',
                            'is_verified' => true,
                        ]);

                        Notification::send([
                            'user_id' => $record->user_id,
                            'type' => Notification::TYPE_AD_APPROVED, // 👈 الحل هنا
                            'title' => 'تم توثيق حسابك ✅',
                            'body' => 'تهانينا! تم توثيق حسابك على إيجاركو',
                        ]);

                        FilamentNotification::make()
                            ->title('تم التوثيق')
                            ->success()
                            ->send();
                    }),

                Action::make('reject_verify')
                    ->label('رفض')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (VendorProfile $r) => $r->verification_status === 'pending')
                    ->action(function (VendorProfile $record) {

                        $record->update([
                            'verification_status' => 'rejected',
                        ]);

                        Notification::send([
                            'user_id' => $record->user_id,
                            'type' => Notification::TYPE_AD_REJECTED,
                            'title' => 'تم رفض التوثيق ❌',
                            'body' => 'للأسف تم رفض طلب التوثيق الخاص بك',
                        ]);

                        FilamentNotification::make()
                            ->title('تم الرفض')
                            ->danger()
                            ->send();
                    }),

                // ⭐ تمييز
                Action::make('feature')
                    ->label('تمييز')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->visible(fn (VendorProfile $r) => $r->vendor_type === 'company' && $r->verification_status === 'approved' && ! $r->activeFeaturedPartner)
                    ->form([
                        \Filament\Forms\Components\Select::make('duration')
                            ->label('المدة')
                            ->options([7 => '7 أيام', 15 => '15 يوم', 30 => '30 يوم', 0 => 'دائم'])
                            ->default(30)
                            ->required(),
                    ])
                    ->action(function (VendorProfile $record, array $data) {
                        \App\Models\FeaturedPartner::updateOrCreate(
                            ['vendor_profile_id' => $record->id],
                            [
                                'marketplace_id' => $record->marketplace_id,
                                'name' => $record->display_name ?: 'شركة بدون اسم',
                                'logo' => $record->user->avatar ?? null,
                                'website' => $record->website,
                                'price' => 0,
                                'is_active' => true,
                                'starts_at' => now(),
                                'expires_at' => $data['duration'] > 0 ? now()->addDays($data['duration']) : null,
                            ]
                        );
                        FilamentNotification::make()->title('تم تمييز الشركة بنجاح')->warning()->send();
                    }),

                // ⛔ إلغاء التمييز
                Action::make('unfeature')
                    ->label('إلغاء التمييز')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (VendorProfile $r) => $r->vendor_type === 'company' && $r->activeFeaturedPartner !== null)
                    ->action(function (VendorProfile $record) {
                        if ($record->activeFeaturedPartner) {
                            $record->activeFeaturedPartner->update(['is_active' => false]);
                        }
                        FilamentNotification::make()->title('تم إلغاء تمييز الشركة')->success()->send();
                    }),

                Action::make('unban_vendor_user')
                    ->label('رفع الحظر')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (VendorProfile $record): bool => (bool) ($record->user?->isBanned() ?? false)
                        && (auth('admin')->user()?->can('users.edit') || auth('admin')->user()?->can('reports.manage') || false))
                    ->action(function (VendorProfile $record): void {
                        if ($record->user) {
                            app(AdReportService::class)->unbanUser($record->user, auth('admin')->id());
                            FilamentNotification::make()->title('تم رفع الحظر عن حساب المعلن')->success()->send();
                        }
                    }),

                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }
}
