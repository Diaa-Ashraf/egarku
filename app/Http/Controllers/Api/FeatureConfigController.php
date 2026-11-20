<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Feature\JoinWaitlistRequest;
use App\Services\FeatureFlagService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class FeatureConfigController extends Controller
{
    use ApiResponse;

    public function __construct(
        private FeatureFlagService $featureFlagService
    ) {}

    public function index(): JsonResponse
    {
        return $this->success($this->featureFlagService->allPublic());
    }

    public function joinWaitlist(JoinWaitlistRequest $request): JsonResponse
    {
        $entry = $this->featureFlagService->joinWaitlist(
            $request->validated(),
            $request->user('sanctum')?->id
        );

        return $this->created($entry, 'تم تسجيل اهتمامك في قائمة الانتظار بنجاح');
    }
}
