<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Phase2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Phase2\StoreManagedPropertyRequest;
use App\Services\ManagedPropertyService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManagedPropertyController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ManagedPropertyService $managedPropertyService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated(
            $this->managedPropertyService->myProperties((int) $request->user()->id)
        );
    }

    public function store(StoreManagedPropertyRequest $request): JsonResponse
    {
        $property = $this->managedPropertyService->submitProperty(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($property, 'تم تسجيل الوحدة في خدمة التأجير المفروش المُدار بنجاح.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $property = $this->managedPropertyService->showProperty((int) $request->user()->id, $id);

        return $this->success($property, 'تم جلب تفاصيل الوحدة المُدارة بنجاح.');
    }
}
