<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\AdReportAction;
use App\Enums\AdReportReason;
use App\Enums\AdReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ad\StoreAdReportRequest;
use App\Models\AdReport;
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

            return $this->created(
                $this->formatReportPayload($report),
                'تم استلام بلاغك بنجاح وسيتم فحصه من فريق المراجعة'
            );
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            $code = in_array($e->getCode(), [400, 401, 403, 404, 422, 500], true) ? $e->getCode() : 400;

            return $this->error($e->getMessage(), $code);
        }
    }

    public function myReports(): JsonResponse
    {
        $paginator = $this->adReportService->listUserReports((int) auth()->id(), 15);
        $items = $paginator->getCollection()
            ->map(fn (AdReport $report): array => $this->formatReportPayload($report))
            ->values();

        return $this->success([
            'items' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $report = $this->adReportService->findUserReport($id, (int) auth()->id());

            return $this->success($this->formatReportPayload($report));
        } catch (ModelNotFoundException) {
            return $this->notFound('البلاغ غير موجود');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReportPayload(AdReport $report): array
    {
        $statusEnum = $report->status instanceof AdReportStatus
            ? $report->status
            : AdReportStatus::tryFrom((string) $report->status);
        $reasonEnum = $report->reason instanceof AdReportReason
            ? $report->reason
            : AdReportReason::tryFrom((string) $report->reason);
        $actionEnum = $report->action_taken instanceof AdReportAction
            ? $report->action_taken
            : AdReportAction::tryFrom((string) ($report->action_taken ?? 'none'));

        $actionLabel = $report->actionDisplayLabel();

        return [
            'id' => $report->id,
            'ad_id' => $report->ad_id,
            'ad' => $report->relationLoaded('ad') && $report->ad ? [
                'id' => $report->ad->id,
                'title' => $report->ad->title,
                'share_slug' => $report->ad->share_slug ?? null,
                'status' => $report->ad->status ?? null,
            ] : null,
            'reason' => $reasonEnum?->value ?? (string) $report->reason,
            'reason_label' => $reasonEnum?->label() ?? (string) $report->reason,
            'details' => $report->details,
            'evidence_image_urls' => $report->evidence_image_urls,
            'status' => $statusEnum?->value ?? (string) $report->status,
            'status_label' => $statusEnum?->label() ?? (string) $report->status,
            'action_taken' => $actionEnum?->value ?? 'none',
            'action_label' => $actionLabel,
            'resolution_note' => $report->resolution_note,
            'reviewed_at' => $report->reviewed_at?->toIso8601String(),
            'created_at' => $report->created_at?->toIso8601String(),
        ];
    }
}
