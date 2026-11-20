<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\StoreMarketingOrderRequest;
use App\Services\MarketingOrderService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketingOrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private MarketingOrderService $marketingOrderService
    ) {}

    public function catalog(): JsonResponse
    {
        return $this->success($this->marketingOrderService->catalog());
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $orders = $this->marketingOrderService->listForUser((int) auth()->id(), $perPage);

        return $this->paginated($orders);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $order = $this->marketingOrderService->showForUser($id, (int) auth()->id());

            return $this->success($order);
        } catch (ModelNotFoundException) {
            return $this->notFound('طلب باقة التسويق غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function store(StoreMarketingOrderRequest $request): JsonResponse
    {
        try {
            $result = $this->marketingOrderService->createOrder($request->validated(), (int) auth()->id());

            return $this->created($result, 'تم إنشاء طلب باقة تسويق الوحدة بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    private function resolveCode(\Exception $e): int
    {
        $code = (int) $e->getCode();

        return in_array($code, [400, 401, 403, 404, 422, 500], true) ? $code : 400;
    }
}
