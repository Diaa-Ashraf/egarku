<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeaturedAdsRequest;
use App\Interfaces\Services\AdServiceInterface;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class FeaturedAdsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AdServiceInterface $adService
    ) {}

    // GET /api/featured-ads
    public function index(FeaturedAdsRequest $request): JsonResponse
    {
        $ads = $this->adService->getFeaturedAds($request->validated());

        return $this->paginated($ads);
    }
}
