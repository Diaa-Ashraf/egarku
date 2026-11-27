<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Interfaces\Services\MarketplaceServiceInterface;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    use ApiResponse;

    private const ALLOWED_FILTER_KEYS = [
        'q', 'city_id', 'area_id', 'area_ids', 'category_id',
        'price_min', 'price_max', 'price_unit', 'bedrooms', 'bedrooms_min', 'bedrooms_max',
        'property_type', 'finishing_type', 'is_furnished', 'move_in_date',
        'rental_duration_months', 'pets_allowed', 'has_parking',
        'direct_owner_only', 'for_expats', 'is_for_expats', 'for_students', 'is_for_students',
        'b2b_ready', 'is_b2b_ready', 'verified_only', 'is_verified_listing',
        'fields', 'sort', 'page',
    ];

    public function __construct(
        private MarketplaceServiceInterface $marketplaceService
    ) {}

    // GET /api/marketplaces — قائمة الأسواق للاختيار (تسجيل / فلاتر)
    public function index(): JsonResponse
    {
        return $this->success($this->marketplaceService->getActiveMarketplaces());
    }

    // GET /api/marketplace/{slug}
    // بيانات السوق + كاتيجوريز + فيلدات + مميزات
    // + بانرات + شركاء مميزون + إعلانات مميزة + إعلانات عادية (12)
    public function show(string $slug, Request $request): JsonResponse
    {
        try {
            $filters = array_filter(
                $request->only(self::ALLOWED_FILTER_KEYS),
                static fn (mixed $v): bool => $v !== null && $v !== ''
            );
            $data = $this->marketplaceService->getMarketplacePage($slug, $filters);

            return $this->success($data);
        } catch (ModelNotFoundException) {
            return $this->notFound('السوق غير موجود');
        }
    }

    // GET /api/marketplace/{slug}/ads?city_id=1&category_id=2&price_min=500&fields[rooms]=3
    public function ads(string $slug, Request $request): JsonResponse
    {
        try {
            $ads = $this->marketplaceService->getAds($slug, $request->only(self::ALLOWED_FILTER_KEYS));

            return $this->paginated($ads);
        } catch (ModelNotFoundException) {
            return $this->notFound('السوق غير موجود');
        }
    }
}
