<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matching\InviteTenantRequest;
use App\Http\Requests\Matching\ParseMatchPromptRequest;
use App\Http\Requests\Matching\RespondMatchInvitationRequest;
use App\Http\Requests\Matching\StoreMatchProfileRequest;
use App\Http\Requests\Matching\UpdateMatchProfileRequest;
use App\Services\MatchingService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private MatchingService $matchingService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $profiles = $this->matchingService->listProfilesForUser((int) auth()->id(), $perPage);

        return $this->paginated($profiles);
    }

    public function store(StoreMatchProfileRequest $request): JsonResponse
    {
        $profile = $this->matchingService->createProfile($request->validated(), (int) auth()->id());

        return $this->created($profile, 'تم حفظ ملف التطابق وتفعيل التنبيهات بنجاح');
    }

    public function show(int $id): JsonResponse
    {
        try {
            $profile = $this->matchingService->getProfileForUser($id, (int) auth()->id());

            return $this->success($profile);
        } catch (ModelNotFoundException) {
            return $this->notFound('ملف التطابق غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function update(UpdateMatchProfileRequest $request, int $id): JsonResponse
    {
        try {
            $profile = $this->matchingService->updateProfile($id, $request->validated(), (int) auth()->id());

            return $this->success($profile, 'تم تحديث ملف التطابق بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('ملف التطابق غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->matchingService->deleteProfile($id, (int) auth()->id());

            return $this->success(message: 'تم حذف ملف التطابق بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('ملف التطابق غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function matches(int $id, Request $request): JsonResponse
    {
        try {
            $limit = $request->filled('limit') ? (int) $request->query('limit') : null;
            $result = $this->matchingService->getTopMatchesForProfile($id, (int) auth()->id(), $limit);

            return $this->success($result);
        } catch (ModelNotFoundException) {
            return $this->notFound('ملف التطابق غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function parsePrompt(ParseMatchPromptRequest $request): JsonResponse
    {
        $parsed = $this->matchingService->parseNaturalPrompt($request->validated('prompt'));

        return $this->success($parsed);
    }

    public function invitations(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $invitations = $this->matchingService->listInvitationsForTenant((int) auth()->id(), $perPage);

        return $this->paginated($invitations);
    }

    public function respondInvitation(RespondMatchInvitationRequest $request, int $id): JsonResponse
    {
        try {
            $invitation = $this->matchingService->respondToInvitation(
                $id,
                $request->validated('status'),
                (int) auth()->id()
            );

            return $this->success($invitation, 'تم تسجيل ردك على دعوة المعاينة بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('الدعوة غير موجودة');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function matchingTenants(int $id, Request $request): JsonResponse
    {
        try {
            $minScore = max(0, min(100, (int) $request->query('min_score', 70)));
            $limit = min(50, max(1, (int) $request->query('limit', 20)));
            $result = $this->matchingService->getMatchingTenantsForAd($id, (int) auth()->id(), $minScore, $limit);

            return $this->success($result);
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان غير موجود');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), $this->resolveCode($e));
        }
    }

    public function inviteTenant(InviteTenantRequest $request, int $id): JsonResponse
    {
        try {
            $invitation = $this->matchingService->inviteTenantForAd(
                $id,
                (int) $request->validated('match_profile_id'),
                (int) auth()->id(),
                $request->validated('message')
            );

            return $this->created($invitation, 'تم إرسال دعوة المعاينة للمستأجر بنجاح');
        } catch (ModelNotFoundException) {
            return $this->notFound('الإعلان أو طلب المستأجر غير موجود');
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
