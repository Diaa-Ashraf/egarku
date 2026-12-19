<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Schemas;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Models\AdReport;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AdReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('تفاصيل البلاغ')
                    ->columns(2)
                    ->components([
                        Select::make('ad_id')
                            ->label('الإعلان المُبلّغ عنه')
                            ->relationship('ad', 'title')
                            ->disabled(),

                        Select::make('reporter_id')
                            ->label('المُبلّغ')
                            ->relationship('reporter', 'name')
                            ->disabled(),

                        Select::make('reported_user_id')
                            ->label('المعلن المُبلّغ ضده')
                            ->relationship('reportedUser', 'name')
                            ->disabled(),

                        Select::make('reason')
                            ->label('سبب البلاغ')
                            ->options(AdReportReason::options())
                            ->disabled(),

                        Select::make('status')
                            ->label('حالة البلاغ')
                            ->options(AdReportStatus::options())
                            ->disabled()
                            ->dehydrated(false),

                        Select::make('action_taken')
                            ->label('القرار المتخذ')
                            ->options(AdReportAction::options())
                            ->default(AdReportAction::None->value)
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('details')
                            ->label('تفاصيل المستخدم')
                            ->disabled()
                            ->columnSpanFull(),

                        FileUpload::make('evidence_images')
                            ->label('صور الإثبات')
                            ->disk('public')
                            ->directory('ad-reports')
                            ->multiple()
                            ->openable()
                            ->downloadable()
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('ملاحظات الإدارة')
                    ->description(function (?AdReport $record): string {
                        $isOpen = $record === null || in_array($record->status, [
                            AdReportStatus::Pending,
                            AdReportStatus::UnderReview,
                        ], true);

                        return $isOpen
                            ? 'لتغيير حالة البلاغ أو تنفيذ تحذير رسمي أو إخفاء إعلان أو حظر حساب، استخدم أزرار القرار أعلى الصفحة. الحفظ أدناه يحفظ نص الملاحظات وملخص القرار فقط.'
                            : 'هذا البلاغ مغلق بالفعل. الحفظ أدناه يحدّث الملاحظات الداخلية وملخص القرار فقط.';
                    })
                    ->components([
                        Textarea::make('admin_notes')
                            ->label('ملاحظات الإدارة (داخلية)')
                            ->rows(3),

                        Textarea::make('resolution_note')
                            ->label('ملخص القرار (يظهر لصاحب البلاغ)')
                            ->rows(2),
                    ]),
            ]);
    }
}
