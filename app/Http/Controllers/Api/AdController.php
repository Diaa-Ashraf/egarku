<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ad\ContactAdRequest;
use App\Http\Requests\Ad\GenerateAdDraftRequest;
use App\Http\Requests\Ad\StoreAdRequest;
use App\Http\Requests\Ad\UpdateAdRequest;
use App\Interfaces\Services\AdServiceInterface;
use App\Services\AdDraftGeneratorService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AdServiceInterface $adService,
        private AdDraftGeneratorService $adDraftGeneratorService,
    ) {}

    // POST /api/ads/ai-draft
    public function generateDraft(GenerateAdDraftRequest $request): JsonResponse
    {
        $payload = $this->adDraftGeneratorService->generate($request->validated(), (int) auth()->id());

        return $this->success($payload, 'تم تجهيز مسودة الإعلان بنجاح');
    }

    // GET /api/ads/{id}
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $rawSource = $request->query('src', $request->query('utm_source'));
            $data = $this->adService->show($id, auth('sanctum')->id(), is_string($rawSource) ? $rawSource : null);

            return $this->success($data)->header('Cache-Control', 'no-store, private');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        }
    }

    // POST /api/ads
    public function store(StoreAdRequest $request): JsonResponse
    {
        $ad = $this->adService->store($request->validated(), (int) auth()->id());

        return $this->created($ad, 'تم إرسال إعلانك للمراجعة');
    }

    // PUT /api/ads/{id}
    public function update(UpdateAdRequest $request, int $id): JsonResponse
    {
        try {
            $ad = $this->adService->update($id, $request->validated(), (int) auth()->id());
            $message = ($ad->status ?? null) === 'active'
                ? 'تم حفظ الإعلان بدون تغييرات'
                : 'تم التعديل وإعادة الإرسال للمراجعة';

            return $this->success($ad, $message);
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            if ($e->getCode() === 403) {
                return $this->error($e->getMessage(), 403);
            }
            throw $e;
        }
    }

    // POST /api/ads/{id}/renew
    public function renew(int $id): JsonResponse
    {
        try {
            $ad = $this->adService->renew($id, (int) auth()->id());

            return $this->success($ad, 'تم تجديد الإعلان لمدة 90 يوماً بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            if ($e->getCode() === 403) {
                return $this->error($e->getMessage(), 403);
            }
            throw $e;
        }
    }

    // DELETE /api/ads/{id}
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->adService->destroy($id, (int) auth()->id());

            return $this->success(message: 'تم حذف الإعلان');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            if ($e->getCode() === 403) {
                return $this->error($e->getMessage(), 403);
            }
            throw $e;
        }
    }

    // POST /api/ads/{id}/contact
    public function contact(ContactAdRequest $request, int $id): JsonResponse
    {
        try {
            $rawSource = $request->validated('source') ?? $request->query('src');
            $data = $this->adService->contact(
                $id,
                $request->type,
                auth('sanctum')->id(),
                (string) $request->ip(),
                $request->message,
                $request->boolean('wants_whatsapp_reply'),
                is_string($rawSource) ? $rawSource : null
            );

            return $this->success($data)->header('Cache-Control', 'no-store, private');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        }
    }

    // POST /api/ads/{id}/save
    public function save(int $id): JsonResponse
    {
        $result = $this->adService->toggleSave($id, (int) auth()->id());

        return $this->success($result);
    }

    // GET /api/ads/saved-ids
    public function savedIds(): JsonResponse
    {
        $ids = $this->adService->getSavedIds((int) auth()->id());

        return $this->success(['ids' => $ids]);
    }

    // GET /api/ads/saved-ads
    public function savedAds(): JsonResponse
    {
        $ads = $this->adService->getSaved((int) auth()->id());

        return $this->paginated($ads);
    }
}
