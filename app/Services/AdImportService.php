<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\FinishingType;
use App\Enums\PropertyType;
use App\Models\Ad;
use App\Models\AdImportBatch;
use App\Models\Area;
use App\Models\Category;
use App\Models\City;
use App\Models\Marketplace;
use App\Models\VendorProfile;
use App\Support\CacheVersion;
use App\Support\SpreadsheetReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdImportService
{
    public function __construct(
        private MatchingService $matchingService,
    ) {}

    /**
     * Generate a downloadable UTF-8 CSV template with sample Egyptian listings.
     */
    public function buildTemplateCsv(): string
    {
        $headers = [
            'العنوان',
            'الوصف',
            'السوق',
            'الفئة',
            'المحافظة',
            'المنطقة',
            'السعر',
            'وحدة السعر',
            'عدد الغرف',
            'عدد الحمامات',
            'المساحة م2',
            'التشطيب',
            'مفروش',
            'سكن طلبة',
            'للمغتربين',
        ];

        $sampleRows = [
            [
                'شقة 3 غرف مفروشة في سموحة قريبة من النادي',
                'شقة عائلية فسيحة 145 متراً بتشطيب سوبر لوكس ومفروشة بالكامل في قلب سموحة بالإسكندرية مع بلكونة مشمسة.',
                'عقارات سكنية وتجارية',
                'شقق سكنية',
                'الأسكندرية',
                'سموحة',
                '15000',
                'شهري',
                '3',
                '2',
                '145',
                'سوبر لوكس',
                'نعم',
                'لا',
                'لا',
            ],
            [
                'استوديو مودرن مفروش في المعادي بجوار المترو',
                'استوديو عملي مكيف بالكامل ومجهز بأثاث حديث على بعد 5 دقائق من محطة مترو المعادي وشارع 9.',
                'عقارات سكنية وتجارية',
                'شقق سكنية',
                'القاهرة',
                'المعادي',
                '10500',
                'شهري',
                '1',
                '1',
                '70',
                'مفروش مودرن',
                'نعم',
                'لا',
                'نعم',
            ],
        ];

        return SpreadsheetReader::buildCsv($headers, $sampleRows);
    }

    /**
     * Parse an uploaded XLSX/CSV file into a validated preview table.
     *
     * @return array<string, mixed>
     */
    public function previewFromFile(UploadedFile $file, ?int $defaultMarketplaceId = null): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'csv');
        $rawRows = SpreadsheetReader::readFile($file->getRealPath() ?: $file->getPathname(), $ext);

        if (count($rawRows) < 2) {
            throw new \Exception('الملف لا يحتوي على صفوف بيانات كافية (يجب وجود صف عناوين ثم صف إعلان واحد على الأقل).', 422);
        }

        $headers = array_shift($rawRows);
        $mappedHeaders = $this->mapColumnHeaders($headers);

        $normalizedInputs = [];
        foreach (array_slice($rawRows, 0, 100) as $row) {
            $assoc = [];
            foreach ($mappedHeaders as $colIndex => $fieldKey) {
                if ($fieldKey !== null && isset($row[$colIndex])) {
                    $assoc[$fieldKey] = trim((string) $row[$colIndex]);
                }
            }
            $normalizedInputs[] = $assoc;
        }

        return $this->evaluatePreviewRows($normalizedInputs, $defaultMarketplaceId, $ext, $file->getClientOriginalName());
    }

    /**
     * Parse pasted plain-text ad lines (e.g. copied from Facebook/OLX/WhatsApp) into preview rows.
     *
     * @return array<string, mixed>
     */
    public function previewFromText(string $rawText, ?int $defaultMarketplaceId = null): array
    {
        $lines = preg_split('/\r?\n+/', trim($rawText)) ?: [];
        $inputs = [];

        foreach (array_slice($lines, 0, 100) as $line) {
            $clean = trim($line);
            if (mb_strlen($clean) < 5) {
                continue;
            }

            if (str_contains($clean, '|')) {
                $parts = array_map('trim', explode('|', $clean));
                $inputs[] = [
                    'title' => $parts[0] ?? $clean,
                    'area_name' => $parts[1] ?? '',
                    'price' => $parts[2] ?? '',
                    'bedrooms_count' => $parts[3] ?? '',
                    'description' => $parts[4] ?? $clean,
                ];

                continue;
            }

            $parsed = $this->matchingService->parseNaturalPrompt($clean);
            $criteria = $parsed['parsed_criteria'] ?? [];

            $inputs[] = [
                'title' => mb_substr($clean, 0, 120),
                'description' => $clean,
                'city_id' => $criteria['city_id'] ?? null,
                'area_id' => $criteria['preferred_area_ids'][0] ?? null,
                'price' => $this->extractFallbackNumber($clean, $criteria),
                'price_unit' => $criteria['price_unit'] ?? 'monthly',
                'bedrooms_count' => $criteria['bedrooms_min'] ?? null,
                'is_furnished' => (bool) ($criteria['is_furnished'] ?? false),
                'is_for_students' => (bool) ($criteria['is_for_students'] ?? false),
                'is_for_expats' => (bool) ($criteria['is_for_expats'] ?? false),
            ];
        }

        if ($inputs === []) {
            throw new \Exception('لم يتم التعرف على أي إعلان داخل النص المُلصق.', 422);
        }

        return $this->evaluatePreviewRows($inputs, $defaultMarketplaceId, 'text', null);
    }

    /**
     * Commit corrected preview rows to the database inside a transaction.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function commit(array $payload, int $targetUserId, ?int $adminId = null): array
    {
        $catalogs = $this->getCatalogs();
        $vendorProfile = VendorProfile::query()
            ->where('user_id', $targetUserId)
            ->select(['id', 'marketplace_id'])
            ->first();

        $selectedRows = array_values(array_filter(
            $payload['rows'] ?? [],
            static fn (array $r): bool => filter_var($r['include'] ?? true, FILTER_VALIDATE_BOOLEAN)
        ));

        if ($selectedRows === []) {
            throw new \Exception('لم يتم تحديد أي صفوف صالحة للحفظ.', 422);
        }

        $evaluated = $this->evaluatePreviewRows(
            $selectedRows,
            $vendorProfile?->marketplace_id ? (int) $vendorProfile->marketplace_id : null,
            (string) ($payload['source_type'] ?? 'csv'),
            $payload['original_filename'] ?? null
        );

        $rowsToSave = array_values(array_filter(
            $evaluated['rows'],
            static fn (array $r): bool => $r['status'] !== 'error'
        ));

        if ($rowsToSave === []) {
            throw new \Exception('كل الصفوف المحددة تحتوي على أخطاء؛ يرجى تصحيح المنطقة أو السعر أو العنوان أولاً.', 422);
        }

        $skippedErrors = array_values(array_filter(
            $evaluated['rows'],
            static fn (array $r): bool => $r['status'] === 'error'
        ));

        $result = DB::transaction(function () use (
            $rowsToSave,
            $skippedErrors,
            $selectedRows,
            $targetUserId,
            $adminId,
            $vendorProfile,
            $payload
        ): array {
            $batch = AdImportBatch::create([
                'user_id' => $targetUserId,
                'uploaded_by_admin_id' => $adminId,
                'source_type' => (string) ($payload['source_type'] ?? 'csv'),
                'original_filename' => $payload['original_filename'] ?? null,
                'total_rows' => count($selectedRows),
                'valid_rows' => count($rowsToSave),
                'imported_rows' => count($rowsToSave),
                'failed_rows' => count($skippedErrors),
                'status' => $skippedErrors === [] ? 'committed' : 'partial',
                'errors_summary' => array_map(static fn (array $err): array => [
                    'row_number' => $err['row_number'],
                    'title' => $err['title'],
                    'errors' => $err['errors'],
                ], $skippedErrors),
            ]);

            $createdIds = [];
            foreach ($rowsToSave as $row) {
                $ad = Ad::create([
                    'user_id' => $targetUserId,
                    'vendor_profile_id' => $vendorProfile?->id,
                    'import_batch_id' => $batch->id,
                    'marketplace_id' => (int) $row['marketplace_id'],
                    'category_id' => (int) $row['category_id'],
                    'area_id' => (int) $row['area_id'],
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'price' => (float) $row['price'],
                    'price_unit' => $row['price_unit'] ?: 'monthly',
                    'property_type' => $row['property_type'] ?: PropertyType::Apartment->value,
                    'bedrooms_count' => $row['bedrooms_count'],
                    'bathrooms_count' => $row['bathrooms_count'],
                    'area_sqm' => $row['area_sqm'],
                    'finishing_type' => $row['finishing_type'] ?: null,
                    'is_furnished' => (bool) $row['is_furnished'],
                    'is_for_students' => (bool) $row['is_for_students'],
                    'is_for_expats' => (bool) $row['is_for_expats'],
                    'availability_status' => AvailabilityStatus::Available->value,
                    'status' => 'pending',
                    'last_availability_confirmed_at' => now(),
                    'expires_at' => now()->addDays(90),
                ]);

                $createdIds[] = $ad->id;
            }

            return [
                'batch' => $batch,
                'created_ids' => $createdIds,
                'imported_count' => count($createdIds),
                'skipped_count' => count($skippedErrors),
                'skipped_rows' => $skippedErrors,
            ];
        });

        Cache::forget('admin_stats');
        CacheVersion::bump('ads', 'dashboard', 'admin_notifications');

        return $result;
    }

    /**
     * Evaluate and normalize preview rows against platform catalogs & quality rules.
     *
     * @param  array<int, array<string, mixed>>  $rawInputs
     * @return array<string, mixed>
     */
    private function evaluatePreviewRows(
        array $rawInputs,
        ?int $defaultMarketplaceId,
        string $sourceType,
        ?string $originalFilename
    ): array {
        $catalogs = $this->getCatalogs();
        $marketplaces = collect($catalogs['marketplaces']);
        $categories = collect($catalogs['categories']);
        $cities = collect($catalogs['cities']);
        $areas = collect($catalogs['areas']);

        $defaultMp = ($defaultMarketplaceId ? $marketplaces->firstWhere('id', $defaultMarketplaceId) : null)
            ?? $marketplaces->firstWhere('slug', 'real-estate')
            ?? $marketplaces->first();

        $rows = [];
        $validCount = 0;
        $warningCount = 0;
        $errorCount = 0;

        foreach ($rawInputs as $idx => $raw) {
            $errors = [];
            $warnings = [];

            $title = trim((string) ($raw['title'] ?? ''));
            $description = trim((string) ($raw['description'] ?? ''));
            $price = $this->parseNumeric($raw['price'] ?? null);
            $priceUnit = $this->normalizePriceUnit((string) ($raw['price_unit'] ?? 'monthly'));
            $bedroomsCount = $this->parseNullableInt($raw['bedrooms_count'] ?? null);
            $bathroomsCount = $this->parseNullableInt($raw['bathrooms_count'] ?? null);
            $areaSqm = $this->parseNullableInt($raw['area_sqm'] ?? null);
            $finishingType = $this->normalizeFinishing((string) ($raw['finishing_type'] ?? ''));
            $isFurnished = $this->parseBoolean($raw['is_furnished'] ?? false)
                || in_array($finishingType, [
                    FinishingType::Furnished->value,
                    FinishingType::FurnishedModern->value,
                    FinishingType::FurnishedClassic->value,
                ], true);
            $isForStudents = $this->parseBoolean($raw['is_for_students'] ?? false);
            $isForExpats = $this->parseBoolean($raw['is_for_expats'] ?? false);

            // Resolve marketplace
            $marketplaceId = ! empty($raw['marketplace_id']) ? (int) $raw['marketplace_id'] : null;
            if (! $marketplaceId && ! empty($raw['marketplace_name'])) {
                $normMp = $this->normalizeArabic((string) $raw['marketplace_name']);
                $matchedMp = $marketplaces->first(fn (array $m): bool => str_contains($this->normalizeArabic($m['name']), $normMp));
                $marketplaceId = $matchedMp ? (int) $matchedMp['id'] : null;
            }
            $marketplaceId ??= $defaultMp ? (int) $defaultMp['id'] : null;

            // Resolve category within marketplace
            $mpCategories = $categories->where('marketplace_id', $marketplaceId);
            $categoryId = ! empty($raw['category_id']) ? (int) $raw['category_id'] : null;
            if ($categoryId && ! $mpCategories->contains('id', $categoryId)) {
                $categoryId = null;
            }
            if (! $categoryId && ! empty($raw['category_name'])) {
                $normCat = $this->normalizeArabic((string) $raw['category_name']);
                $matchedCat = $mpCategories->first(fn (array $c): bool => str_contains($this->normalizeArabic($c['name']), $normCat));
                $categoryId = $matchedCat ? (int) $matchedCat['id'] : null;
            }
            if (! $categoryId && $mpCategories->isNotEmpty()) {
                $fallbackCat = $mpCategories->firstWhere('slug', 'apartments') ?? $mpCategories->first();
                $categoryId = $fallbackCat ? (int) $fallbackCat['id'] : null;
            }

            // Resolve city & area
            $cityId = ! empty($raw['city_id']) ? (int) $raw['city_id'] : null;
            $areaId = ! empty($raw['area_id']) ? (int) $raw['area_id'] : null;
            $cityNameRaw = trim((string) ($raw['city_name'] ?? ''));
            $areaNameRaw = trim((string) ($raw['area_name'] ?? ''));

            if (! $cityId && $cityNameRaw !== '') {
                $normCity = $this->normalizeArabic($cityNameRaw);
                $matchedCity = $cities->first(fn (array $c): bool => $this->normalizeArabic($c['name']) === $normCity
                    || str_contains($this->normalizeArabic($c['name']), $normCity)
                    || str_contains($normCity, $this->normalizeArabic($c['name'])));
                $cityId = $matchedCity ? (int) $matchedCity['id'] : null;
            }

            if (! $areaId && $areaNameRaw !== '') {
                $normArea = $this->normalizeArabic($areaNameRaw);
                $candidateAreas = $cityId ? $areas->where('city_id', $cityId) : $areas;
                $matchedArea = $candidateAreas->first(fn (array $a): bool => $this->normalizeArabic($a['name']) === $normArea)
                    ?? $candidateAreas->first(fn (array $a): bool => str_contains($this->normalizeArabic($a['name']), $normArea)
                        || str_contains($normArea, $this->normalizeArabic($a['name'])));

                if ($matchedArea) {
                    $areaId = (int) $matchedArea['id'];
                    $cityId ??= (int) $matchedArea['city_id'];
                }
            } elseif ($areaId) {
                $matchedArea = $areas->firstWhere('id', $areaId);
                if ($matchedArea) {
                    $cityId ??= (int) $matchedArea['city_id'];
                    $areaNameRaw = $areaNameRaw !== '' ? $areaNameRaw : (string) $matchedArea['name'];
                } else {
                    $areaId = null;
                }
            }

            // Validate required fields
            if (mb_strlen($title) < 5) {
                $errors[] = 'عنوان الإعلان مفقود أو أقل من 5 أحرف.';
            }

            if ($price === null || $price <= 0) {
                $errors[] = 'السعر مفقود أو غير صالح (يجب أن يكون أكبر من صفر).';
            }

            if (! $areaId) {
                $errors[] = $areaNameRaw !== ''
                    ? "المنطقة «{$areaNameRaw}» غير مطابقة للقائمة — اخترها من القائمة المنسدلة."
                    : 'المنطقة مطلوبة ولم يتم تحديدها.';
            }

            if (! $marketplaceId || ! $categoryId) {
                $errors[] = 'السوق أو الفئة غير محددين.';
            }

            if (mb_strlen($description) < 30) {
                if ($title !== '' && $errors === []) {
                    $areaDisplay = $areas->firstWhere('id', $areaId)['name'] ?? $areaNameRaw;
                    $description = $description !== ''
                        ? "{$description} — متاح للإيجار في {$areaDisplay} بسعر ".number_format((float) $price, 0).' ج.م.'
                        : "وحدة {$title} متاحة للإيجار في {$areaDisplay} — يرجى استكمال التفاصيل والصور قبل الاعتماد النهائي.";
                    $warnings[] = 'الوصف كان قصيراً وتم استكماله مبدئياً.';
                } else {
                    $errors[] = 'الوصف مطلوب (30 حرفاً على الأقل).';
                }
            }

            $warnings[] = 'بدون صور مرفوعة: سيتم حفظ الإعلان بحالة «قيد المراجعة» حتى ترفع 3 صور من لوحة المعلن.';

            $status = $errors !== [] ? 'error' : ($warnings !== [] ? 'warning' : 'valid');
            if ($status === 'error') {
                $errorCount++;
            } elseif ($status === 'warning') {
                $warningCount++;
            } else {
                $validCount++;
            }

            $resolvedArea = $areaId ? $areas->firstWhere('id', $areaId) : null;
            $resolvedCity = $cityId ? $cities->firstWhere('id', $cityId) : null;

            $rows[] = [
                'row_number' => $idx + 1,
                'include' => $status !== 'error',
                'status' => $status,
                'errors' => $errors,
                'warnings' => $warnings,
                'title' => $title,
                'description' => $description,
                'marketplace_id' => $marketplaceId,
                'category_id' => $categoryId,
                'city_id' => $cityId,
                'area_id' => $areaId,
                'city_name' => $resolvedCity['name'] ?? $cityNameRaw,
                'area_name' => $resolvedArea['name'] ?? $areaNameRaw,
                'price' => $price,
                'price_unit' => $priceUnit,
                'property_type' => $this->inferPropertyType($title),
                'bedrooms_count' => $bedroomsCount,
                'bathrooms_count' => $bathroomsCount,
                'area_sqm' => $areaSqm,
                'finishing_type' => $finishingType,
                'is_furnished' => $isFurnished,
                'is_for_students' => $isForStudents,
                'is_for_expats' => $isForExpats,
            ];
        }

        return [
            'source_type' => $sourceType,
            'original_filename' => $originalFilename,
            'batch_stats' => [
                'total' => count($rows),
                'valid' => $validCount,
                'warning' => $warningCount,
                'error' => $errorCount,
            ],
            'rows' => $rows,
            'catalogs' => $catalogs,
        ];
    }

    /**
     * @return array{marketplaces: list<array<string, mixed>>, categories: list<array<string, mixed>>, cities: list<array<string, mixed>>, areas: list<array<string, mixed>>}
     */
    public function getCatalogs(): array
    {
        return CacheVersion::remember('marketplace', 'import_catalogs', [], 600, static function (): array {
            return [
                'marketplaces' => Marketplace::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug'])->toArray(),
                'categories' => Category::query()->orderBy('sort_order')->get(['id', 'marketplace_id', 'name', 'slug'])->toArray(),
                'cities' => City::query()->orderBy('name')->get(['id', 'name'])->toArray(),
                'areas' => Area::query()->orderBy('name')->get(['id', 'city_id', 'name'])->toArray(),
            ];
        });
    }

    /**
     * @param  list<string>  $headers
     * @return array<int, ?string>
     */
    private function mapColumnHeaders(array $headers): array
    {
        $aliases = [
            'العنوان' => 'title', 'عنوان' => 'title', 'عنوان الاعلان' => 'title', 'title' => 'title',
            'الوصف' => 'description', 'التفاصيل' => 'description', 'description' => 'description',
            'السوق' => 'marketplace_name', 'marketplace' => 'marketplace_name',
            'الفئه' => 'category_name', 'القسم' => 'category_name', 'category' => 'category_name',
            'المحافظه' => 'city_name', 'المدينه' => 'city_name', 'city' => 'city_name',
            'المنطقه' => 'area_name', 'الحي' => 'area_name', 'area' => 'area_name',
            'السعر' => 'price', 'الايجار' => 'price', 'price' => 'price',
            'وحده السعر' => 'price_unit', 'الوحده' => 'price_unit', 'price_unit' => 'price_unit',
            'عدد الغرف' => 'bedrooms_count', 'الغرف' => 'bedrooms_count', 'bedrooms' => 'bedrooms_count', 'bedrooms_count' => 'bedrooms_count',
            'عدد الحمامات' => 'bathrooms_count', 'الحمامات' => 'bathrooms_count', 'bathrooms' => 'bathrooms_count', 'bathrooms_count' => 'bathrooms_count',
            'المساحه' => 'area_sqm', 'المساحه م2' => 'area_sqm', 'المساحه م²' => 'area_sqm', 'area_sqm' => 'area_sqm',
            'التشطيب' => 'finishing_type', 'finishing' => 'finishing_type', 'finishing_type' => 'finishing_type',
            'مفروش' => 'is_furnished', 'furnished' => 'is_furnished', 'is_furnished' => 'is_furnished',
            'سكن طلبه' => 'is_for_students', 'طلبه' => 'is_for_students', 'students' => 'is_for_students', 'is_for_students' => 'is_for_students',
            'للمغتربين' => 'is_for_expats', 'مغتربين' => 'is_for_expats', 'expats' => 'is_for_expats', 'is_for_expats' => 'is_for_expats',
        ];

        $mapped = [];
        foreach ($headers as $idx => $header) {
            $norm = $this->normalizeArabic((string) $header);
            $mapped[$idx] = $aliases[$norm] ?? null;
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $criteria
     */
    private function extractFallbackNumber(string $text, array $criteria): ?float
    {
        if (! empty($criteria['budget_max'])) {
            return (float) $criteria['budget_max'];
        }
        $norm = $this->normalizeArabic($text);
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(الف|الاف|ألف)/u', $norm, $m)) {
            $val = (float) str_replace(',', '', $m[1]);

            return $val < 500 ? $val * 1000.0 : $val;
        }
        if (preg_match('/\b(\d{3,6})\b/', $norm, $m)) {
            return (float) $m[1];
        }

        return null;
    }

    private function parseNumeric(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $clean = preg_replace('/[^\d.]/', '', str_replace(',', '', (string) $value)) ?? '';

        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }

    private function parseNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    private function parseBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $norm = $this->normalizeArabic((string) $value);

        return in_array($norm, ['1', 'true', 'نعم', 'yes', 'مفروش', 'ايوه'], true);
    }

    private function normalizePriceUnit(string $value): string
    {
        $norm = $this->normalizeArabic($value);

        return match (true) {
            str_contains($norm, 'يوم') || $norm === 'daily' => 'daily',
            str_contains($norm, 'اسبوع') || $norm === 'weekly' => 'weekly',
            str_contains($norm, 'سن') || $norm === 'yearly' => 'yearly',
            default => 'monthly',
        };
    }

    private function normalizeFinishing(string $value): string
    {
        $norm = $this->normalizeArabic($value);
        if ($norm === '') {
            return '';
        }

        return match (true) {
            str_contains($norm, 'سوبر') || $norm === 'super_lux' => FinishingType::SuperLux->value,
            str_contains($norm, 'مودرن') || $norm === 'furnished_modern' => FinishingType::FurnishedModern->value,
            str_contains($norm, 'كلاسيك') || $norm === 'furnished_classic' => FinishingType::FurnishedClassic->value,
            str_contains($norm, 'مفروش') || $norm === 'furnished' => FinishingType::Furnished->value,
            str_contains($norm, 'نصف') || str_contains($norm, 'نص') || $norm === 'semi_finished' => FinishingType::SemiFinished->value,
            str_contains($norm, 'لوكس') || $norm === 'lux' => FinishingType::Lux->value,
            default => '',
        };
    }

    private function inferPropertyType(string $title): string
    {
        $norm = $this->normalizeArabic($title);

        return match (true) {
            str_contains($norm, 'فيلا') => PropertyType::Villa->value,
            str_contains($norm, 'دوبلكس') => PropertyType::Duplex->value,
            str_contains($norm, 'استوديو') || str_contains($norm, 'ستوديو') => PropertyType::Studio->value,
            str_contains($norm, 'شاليه') => PropertyType::Chalet->value,
            str_contains($norm, 'غرف') && ! str_contains($norm, 'شقه') => PropertyType::Room->value,
            str_contains($norm, 'مكتب') => PropertyType::Office->value,
            str_contains($norm, 'محل') => PropertyType::Shop->value,
            default => PropertyType::Apartment->value,
        };
    }

    private function normalizeArabic(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[إأآا]/u', 'ا', $text) ?? $text;
        $text = preg_replace('/[ة]/u', 'ه', $text) ?? $text;
        $text = preg_replace('/[ى]/u', 'ي', $text) ?? $text;

        return trim(preg_replace('/[ًٌٍَُِّْ]/u', '', $text) ?? $text);
    }
}
