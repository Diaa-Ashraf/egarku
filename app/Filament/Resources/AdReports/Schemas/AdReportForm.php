<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Schemas;

use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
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

                        Select::make('reason')
                            ->label('سبب البلاغ')
                            ->options(AdReportReason::options())
                            ->disabled(),

                        Select::make('status')
                            ->label('حالة البلاغ')
                            ->options(AdReportStatus::options())
                            ->required(),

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

                Section::make('قرار الإدارة')
                    ->components([
                        Textarea::make('admin_notes')
                            ->label('ملاحظات الإدارة')
                            ->rows(3),
                    ]),
            ]);
    }
}
