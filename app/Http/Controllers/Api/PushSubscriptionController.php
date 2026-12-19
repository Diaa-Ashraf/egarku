<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\DeleteDeviceTokenRequest;
use App\Http\Requests\Notification\StoreDeviceTokenRequest;
use App\Services\PushSubscriptionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class PushSubscriptionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PushSubscriptionService $pushSubscriptionService,
    ) {}

    public function store(StoreDeviceTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $record = $this->pushSubscriptionService->storeToken(
            userId: (int) auth()->id(),
            token: (string) $validated['token'],
            platform: (string) ($validated['platform'] ?? 'web'),
            deviceLabel: isset($validated['device_label']) ? (string) $validated['device_label'] : null,
        );

        return $this->created([
            'id' => $record->id,
            'platform' => $record->platform,
            'device_label' => $record->device_label,
        ], 'تم تفعيل إشعارات الجهاز بنجاح.');
    }

    public function destroy(DeleteDeviceTokenRequest $request): JsonResponse
    {
        $deleted = $this->pushSubscriptionService->deleteToken(
            userId: (int) auth()->id(),
            token: (string) $request->validated('token'),
        );

        return $this->success([
            'removed' => $deleted,
        ], $deleted ? 'تم إيقاف إشعارات هذا الجهاز.' : 'رمز الجهاز غير مسجل لهذا الحساب.');
    }
}
