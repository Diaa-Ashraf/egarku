<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ad\UpdateAvailabilityRequest;
use App\Services\SinglePlayerService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SinglePlayerController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SinglePlayerService $singlePlayerService
    ) {}

    public function show(string $shareSlug, Request $request): JsonResponse
    {
        try {
            $source = $request->query('src', $request->query('utm_source'));
            $data = $this->singlePlayerService->resolvePublicUnit($shareSlug, is_string($source) ? $source : null);

            return $this->success($data)->header('Cache-Control', 'no-store, private');
        } catch (ModelNotFoundException) {
            return $this->notFound('الوحدة المطلوبة غير موجودة');
        }
    }

    public function updateAvailability(UpdateAvailabilityRequest $request, int $id): JsonResponse
    {
        try {
            $ad = $this->singlePlayerService->updateAvailability(
                $id,
                $request->validated('availability_status'),
                (int) auth()->id()
            );

            return $this->success([
                'id' => $ad->id,
                'availability_status' => $ad->availability_status?->value ?? $ad->availability_status,
                'availability_updated_at' => $ad->availability_updated_at?->toIso8601String(),
            ], 'تم تحديث حالة توفر الوحدة بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('الوحدة غير موجودة');
        } catch (\Exception $e) {
            $code = in_array((int) $e->getCode(), [400, 401, 403, 404, 422, 500], true) ? (int) $e->getCode() : 400;

            return $this->error($e->getMessage(), $code);
        }
    }

    public function shareKit(int $id, Request $request): JsonResponse
    {
        try {
            $days = max(1, min(365, (int) $request->query('days', 30)));
            $kit = $this->singlePlayerService->getShareKit($id, (int) auth()->id(), $days);

            return $this->success($kit);
        } catch (ModelNotFoundException) {
            return $this->notFound('الوحدة غير موجودة');
        } catch (\Exception $e) {
            $code = in_array((int) $e->getCode(), [400, 401, 403, 404, 422, 500], true) ? (int) $e->getCode() : 400;

            return $this->error($e->getMessage(), $code);
        }
    }
}
