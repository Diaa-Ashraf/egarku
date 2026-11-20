<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ad\StoreAdReportRequest;
use App\Services\AdReportService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class AdReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AdReportService $adReportService
    ) {}

    public function store(StoreAdReportRequest $request, int $id): JsonResponse
    {
        try {
            $report = $this->adReportService->submitReport(
                $id,
                $request->validated(),
                (int) auth()->id()
            );

            return $this->created($report, 'تم استلام بلاغك بنجاح وسيتم فحصه من فريق المراجعة');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            $code = in_array($e->getCode(), [400, 401, 403, 404, 422, 500], true) ? $e->getCode() : 400;

            return $this->error($e->getMessage(), $code);
        }
    }
}
