<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\Pages;

use App\Enums\AdReportStatus;
use App\Filament\Resources\AdReports\AdReportResource;
use App\Filament\Resources\AdReports\Tables\AdReportsTable;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdReport extends EditRecord
{
    protected static string $resource = AdReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...AdReportsTable::workflowActions(true),
            DeleteAction::make(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('حفظ الملاحظات وملخص القرار فقط');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        $isOpen = in_array($this->getRecord()->status, [
            AdReportStatus::Pending,
            AdReportStatus::UnderReview,
        ], true);

        return $isOpen
            ? 'تم حفظ الملاحظات وملخص القرار فقط (لتطبيق قرار أو تغيير الحالة استخدم الأزرار أعلى الصفحة)'
            : 'تم حفظ الملاحظات وملخص القرار بنجاح';
    }
}
