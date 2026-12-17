<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ReplyCrmLeadRequest;
use App\Http\Requests\Dashboard\UpdateCrmLeadRequest;
use App\Http\Resources\Dashboard\AdAvailabilityResource;
use App\Interfaces\Services\AdServiceInterface;
use App\Interfaces\Services\DashboardServiceInterface;
use App\Services\VendorDigestService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private DashboardServiceInterface $dashboardService
    ) {}

    // GET /api/dashboard/stats
    public function stats(): JsonResponse
    {
        return $this->success(
            $this->dashboardService->getStats((int) auth()->id())
        );
    }

    // GET /api/dashboard/ads
    public function myAds(): JsonResponse
    {
        return $this->paginated(
            $this->dashboardService->getMyAds((int) auth()->id())
        );
    }

    // GET /api/dashboard/subscription
    public function subscription(): JsonResponse
    {
        return $this->success(
            $this->dashboardService->getSubscription((int) auth()->id())
        );
    }

    // GET /api/dashboard/transactions
    public function transactions(): JsonResponse
    {
        return $this->paginated(
            $this->dashboardService->getTransactions((int) auth()->id())
        );
    }

    // GET /api/dashboard/interactions
    public function interactions(): JsonResponse
    {
        return $this->paginated(
            $this->dashboardService->getInteractions((int) auth()->id())
        );
    }

    // GET /api/dashboard/crm/leads
    public function crmLeads(Request $request): JsonResponse
    {
        $result = $this->dashboardService->getCrmLeads(
            (int) auth()->id(),
            $request->only(['status', 'ad_id', 'q'])
        );

        return $this->success([
            'items' => $result['leads']->items(),
            'summary' => $result['summary'],
            'response_report' => $result['response_report'] ?? null,
            'meta' => [
                'current_page' => $result['leads']->currentPage(),
                'last_page' => $result['leads']->lastPage(),
                'per_page' => $result['leads']->perPage(),
                'total' => $result['leads']->total(),
            ],
        ]);
    }

    // PATCH /api/dashboard/crm/leads/{id}
    public function updateCrmLead(UpdateCrmLeadRequest $request, int $id): JsonResponse
    {
        $lead = $this->dashboardService->updateCrmLead(
            (int) auth()->id(),
            $id,
            $request->validated()
        );

        return $this->success($lead, 'تم تحديث بيانات العميل بنجاح');
    }

    // POST /api/dashboard/crm/leads/{id}/reply
    public function replyCrmLead(ReplyCrmLeadRequest $request, int $id): JsonResponse
    {
        $lead = $this->dashboardService->replyCrmLead(
            (int) auth()->id(),
            $id,
            (string) $request->validated('reply')
        );

        return $this->success($lead, 'تم إرسال ردك للعميل بنجاح');
    }

    // GET /api/dashboard/analytics
    public function analytics(): JsonResponse
    {
        return $this->success(
            $this->dashboardService->getAnalytics((int) auth()->id())
        );
    }

    // GET /api/dashboard/reviews
    public function reviews(): JsonResponse
    {
        return $this->paginated(
            $this->dashboardService->getMyReviews((int) auth()->id())
        );
    }

    // POST /api/dashboard/ads/{id}/confirm-availability
    public function confirmAvailability(int $id, AdServiceInterface $adService): JsonResponse
    {
        $ad = $adService->confirmAvailability($id, (int) auth()->id());

        return $this->success(
            new AdAvailabilityResource($ad),
            'تم تأكيد توفر الإعلان بنجاح.'
        );
    }

    // GET /api/dashboard/weekly-digest
    public function weeklyDigest(VendorDigestService $digestService): JsonResponse
    {
        return $this->success(
            $digestService->buildWeeklyDigest((int) auth()->id())
        );
    }
}
