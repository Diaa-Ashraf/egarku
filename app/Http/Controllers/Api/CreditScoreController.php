<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CreditScoreService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreditScoreController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreditScoreService $creditScoreService,
    ) {}

    public function me(Request $request): JsonResponse
    {
        $summary = $this->creditScoreService->getMyCreditSummary((int) $request->user()->id);

        return $this->success($summary, 'تم جلب ملف التقييم الائتماني الإيجاري بنجاح.');
    }

    public function trustProfile(int $userId): JsonResponse
    {
        $profile = $this->creditScoreService->getTrustProfile($userId);

        return $this->success($profile, 'تم جلب ملف الثقة للمستخدم بنجاح.');
    }
}
