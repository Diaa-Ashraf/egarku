<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreContractReviewRequest;
use App\Services\ContractReviewService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ContractReviewService $contractReviewService,
    ) {}

    public function store(StoreContractReviewRequest $request, int $contractId): JsonResponse
    {
        $review = $this->contractReviewService->submitContractReview(
            (int) $request->user()->id,
            $contractId,
            $request->validated()
        );

        $message = $review->published_at !== null
            ? 'تم نشر التقييمين معاً بعد إتمام تقييم الطرفين.'
            : 'تم استلام تقييمك وسينشر فور تقييم الطرف الآخر أو بعد 14 يوماً.';

        return $this->created($review, $message);
    }

    public function contractReviews(Request $request, int $contractId): JsonResponse
    {
        $reviews = $this->contractReviewService->contractReviews(
            (int) $request->user()->id,
            $contractId
        );

        return $this->success($reviews, 'تم جلب تقييمات العقد بنجاح.');
    }

    public function userReviews(Request $request, int $userId): JsonResponse
    {
        $reviews = $this->contractReviewService->userReviews(
            $userId,
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($reviews, 'تم جلب تقييمات المستخدم الموثقة بنجاح.');
    }
}
