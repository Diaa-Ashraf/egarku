<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpdateVendorRequest;
use App\Interfaces\Services\VendorServiceInterface;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    use ApiResponse;

    private const ALLOWED_FILTER_KEYS = [
        'page', 'city_id', 'area_id', 'category_id',
        'price_unit', 'price_min', 'price_max', 'verified_only',
        'is_verified_listing', 'sort', 'fields',
    ];

    public function __construct(
        private VendorServiceInterface $vendorService
    ) {}

    // GET /api/vendors/{id}
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $filters = array_filter(
                $request->only(self::ALLOWED_FILTER_KEYS),
                static fn (mixed $v): bool => $v !== null && $v !== ''
            );
            $data = $this->vendorService->show($id, $filters);

            return $this->success($data);
        } catch (ModelNotFoundException) {
            return $this->notFound('المعلن غير موجود');
        }
    }

    // PUT /api/vendor/profile
    public function update(UpdateVendorRequest $request): JsonResponse
    {
        try {
            $vendor = $this->vendorService->update($request->validated(), (int) auth()->id());

            return $this->success($vendor, 'تم تحديث بياناتك');
        } catch (ModelNotFoundException) {
            return $this->notFound('ليس لديك ملف معلن');
        }
    }
}
