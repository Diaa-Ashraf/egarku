<?php

declare(strict_types=1);

namespace App\Filament\Resources\Ads\Pages;

use App\Filament\Resources\Ads\AdResource;
use App\Models\User;
use App\Services\AdImportService;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\Page;
use Illuminate\Http\UploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportAds extends Page
{
    use WithFileUploads;

    protected static string $resource = AdResource::class;

    protected static ?string $title = 'استيراد إعلانات من Excel / CSV';

    protected string $view = 'filament.resources.ads.pages.import-ads';

    public ?int $targetUserId = null;

    public mixed $importFile = null;

    public string $rawText = '';

    public string $sourceType = 'csv';

    public ?string $originalFilename = null;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $previewRows = [];

    /**
     * @var array{cities: list<array<string, mixed>>, areas: list<array<string, mixed>>}
     */
    public array $catalogs = [
        'cities' => [],
        'areas' => [],
    ];

    /**
     * @var array<int, array{id: int, label: string}>
     */
    public array $vendors = [];

    public static function canAccess(array $parameters = []): bool
    {
        return auth('admin')->user()?->can('ads.create')
            || auth('admin')->user()?->can('ads.manage')
            || false;
    }

    public function mount(AdImportService $importService): void
    {
        $allCatalogs = $importService->getCatalogs();
        $this->catalogs = [
            'cities' => $allCatalogs['cities'] ?? [],
            'areas' => $allCatalogs['areas'] ?? [],
        ];

        $this->vendors = User::query()
            ->select(['id', 'name', 'phone', 'email'])
            ->with('vendorProfile:id,user_id,display_name')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static fn (User $u): array => [
                'id' => $u->id,
                'label' => ($u->vendorProfile?->display_name ?: $u->name).' — '.($u->phone ?: $u->email),
            ])
            ->all();
    }

    public function downloadTemplate(AdImportService $importService): StreamedResponse
    {
        $csv = $importService->buildTemplateCsv();

        return response()->streamDownload(static function () use ($csv): void {
            echo $csv;
        }, 'ejarku-ads-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(AdImportService $importService): void
    {
        if (! $this->importFile && trim($this->rawText) === '') {
            FilamentNotification::make()
                ->title('ارفع ملف Excel/CSV أو الصق نصوص الإعلانات أولاً')
                ->danger()
                ->send();

            return;
        }

        try {
            if ($this->importFile instanceof UploadedFile) {
                $res = $importService->previewFromFile($this->importFile);
            } else {
                $res = $importService->previewFromText($this->rawText);
            }

            $this->sourceType = (string) ($res['source_type'] ?? 'csv');
            $this->originalFilename = $res['original_filename'] ?? null;
            $this->previewRows = $res['rows'] ?? [];

            FilamentNotification::make()
                ->title('تم تجهيز جدول المعاينة ('.count($this->previewRows).' صف)')
                ->success()
                ->send();
        } catch (\Throwable $e) {
            FilamentNotification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function commit(AdImportService $importService): void
    {
        if (! $this->targetUserId) {
            FilamentNotification::make()
                ->title('اختر المعلن / صاحب الحساب المستهدف أولاً')
                ->danger()
                ->send();

            return;
        }

        try {
            $result = $importService->commit([
                'source_type' => $this->sourceType,
                'original_filename' => $this->originalFilename,
                'rows' => $this->previewRows,
            ], $this->targetUserId, (int) auth('admin')->id());

            FilamentNotification::make()
                ->title("تم حفظ {$result['imported_count']} إعلان بنجاح في حساب المعلن")
                ->success()
                ->send();

            $this->previewRows = [];
            $this->importFile = null;
            $this->rawText = '';
        } catch (\Throwable $e) {
            FilamentNotification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
