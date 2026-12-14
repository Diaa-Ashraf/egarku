<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Handover\ConfirmHandoverReportRequest;
use App\Http\Requests\Handover\StoreHandoverReportRequest;
use App\Http\Resources\Handover\HandoverReportResource;
use App\Models\User;
use App\Services\HandoverReportService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class HandoverReportController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly HandoverReportService $handoverReportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $page = (int) $request->query('page', 1);
        $reports = $this->handoverReportService->listForUser((int) auth()->id(), $perPage, $page);
        $reports->through(static fn ($report): HandoverReportResource => new HandoverReportResource($report));

        return $this->paginated($reports);
    }

    public function store(StoreHandoverReportRequest $request): JsonResponse
    {
        $photos = array_values(array_filter(
            $request->file('photos', []),
            static fn ($file): bool => $file instanceof UploadedFile
        ));
        $video = $request->file('video');

        $report = $this->handoverReportService->createReport(
            (int) auth()->id(),
            $request->validated(),
            $photos,
            $video instanceof UploadedFile ? $video : null
        );

        return $this->created(
            new HandoverReportResource($report),
            'تم إنشاء محضر الاستلام المصوّر بنجاح وإتاحته للمشاركة والاعتماد.'
        );
    }

    public function show(int $inspection): JsonResponse
    {
        $report = $this->handoverReportService->findByIdForUser($inspection, (int) auth()->id());

        return $this->success(new HandoverReportResource($report));
    }

    public function showByToken(string $token): JsonResponse
    {
        $report = $this->handoverReportService->findByToken($token);

        return $this->success((new HandoverReportResource($report))->asPublicShare());
    }

    public function confirmByToken(ConfirmHandoverReportRequest $request, string $token): JsonResponse
    {
        $actor = auth('sanctum')->user();
        $report = $this->handoverReportService->confirmByToken(
            $token,
            (string) $request->validated('decision'),
            $request->validated('notes'),
            $actor instanceof User ? $actor : null,
            $request->validated('counterparty_phone')
        );

        $message = $request->validated('decision') === 'approve'
            ? 'تم اعتماد وتجميد المحضر نهائياً وحفظ بصمة التحقق.'
            : 'تم تسجيل ملاحظتك على المحضر وإبلاغ الطرف المنشئ.';

        return $this->success((new HandoverReportResource($report))->asPublicShare(), $message);
    }
}
