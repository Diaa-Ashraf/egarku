<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ad\CommitAdImportRequest;
use App\Http\Requests\Ad\PreviewAdImportRequest;
use App\Services\AdImportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AdImportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AdImportService $adImportService
    ) {}

    public function template(): Response
    {
        $csv = $this->adImportService->buildTemplateCsv();

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ejarku-ads-import-template.csv"',
        ]);
    }

    public function preview(PreviewAdImportRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $marketplaceId = ! empty($data['marketplace_id']) ? (int) $data['marketplace_id'] : null;

            $preview = $request->hasFile('file')
                ? $this->adImportService->previewFromFile($request->file('file'), $marketplaceId)
                : $this->adImportService->previewFromText((string) $data['raw_text'], $marketplaceId);

            return $this->success($preview, 'تم فحص الملف وتجهيز جدول المعاينة');
        } catch (\Throwable $e) {
            $code = in_array((int) $e->getCode(), [400, 422], true) ? (int) $e->getCode() : 422;

            return $this->error($e->getMessage(), $code);
        }
    }

    public function commit(CommitAdImportRequest $request): JsonResponse
    {
        try {
            $result = $this->adImportService->commit(
                $request->validated(),
                (int) auth()->id()
            );

            return $this->created($result, "تم حفظ {$result['imported_count']} إعلان بنجاح في حسابك");
        } catch (\Throwable $e) {
            $code = in_array((int) $e->getCode(), [400, 403, 422], true) ? (int) $e->getCode() : 422;

            return $this->error($e->getMessage(), $code);
        }
    }
}
