<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OldRent\EstimateOldRentRequest;
use App\Services\OldRentEstimateService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class OldRentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly OldRentEstimateService $oldRentEstimateService,
    ) {}

    /**
     * GET /api/old-rent/estimate
     */
    public function estimate(EstimateOldRentRequest $request): JsonResponse
    {
        $result = $this->oldRentEstimateService->estimate($request->validated());

        return $this->success($result);
    }
}
