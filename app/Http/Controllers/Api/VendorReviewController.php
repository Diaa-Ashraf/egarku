<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreVendorReviewRequest;
use App\Http\Resources\Public\VendorReviewResource;
use App\Services\VendorReviewService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class VendorReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private VendorReviewService $vendorReviewService
    ) {}

    public function store(StoreVendorReviewRequest $request, int $id): JsonResponse
    {
        $review = $this->vendorReviewService->storeVerifiedReview(
            $id,
            (int) auth()->id(),
            $request->validated()
        );

        return $this->created(
            new VendorReviewResource($review),
            'تم إضافة تقييمك الموثّق بنجاح.'
        );
    }
}
