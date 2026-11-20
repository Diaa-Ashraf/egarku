<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Phase2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Phase2\StoreLeaseTransferRequest;
use App\Services\LeaseTransferService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaseTransferController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly LeaseTransferService $leaseTransferService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated(
            $this->leaseTransferService->browseListings((int) $request->integer('per_page', 15))
        );
    }

    public function store(StoreLeaseTransferRequest $request): JsonResponse
    {
        $listing = $this->leaseTransferService->createListing(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($listing, 'تم عرض باقي مدة العقد للنقل بنجاح.');
    }

    public function requestTransfer(Request $request, int $id): JsonResponse
    {
        $listing = $this->leaseTransferService->requestTransfer((int) $request->user()->id, $id);

        return $this->success($listing, 'تم إرسال طلب استلام العقد بنجاح.');
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $listing = $this->leaseTransferService->completeTransfer((int) $request->user()->id, $id);

        return $this->success($listing, 'تم نقل عقد الإيجار بنجاح.');
    }
}
