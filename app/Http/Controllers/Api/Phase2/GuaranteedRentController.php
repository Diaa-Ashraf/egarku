<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Phase2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Phase2\StoreGuaranteedRentEnquiryRequest;
use App\Services\GuaranteedRentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuaranteedRentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly GuaranteedRentService $guaranteedRentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated(
            $this->guaranteedRentService->myEnquiries((int) $request->user()->id)
        );
    }

    public function store(StoreGuaranteedRentEnquiryRequest $request): JsonResponse
    {
        $enquiry = $this->guaranteedRentService->submitEnquiry(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($enquiry, 'تم استلام طلب التأجير المضمون بنجاح.');
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        $enquiry = $this->guaranteedRentService->acceptOffer((int) $request->user()->id, $id);

        return $this->success($enquiry, 'تم قبول عرض التأجير المضمون وتفعيل العقد.');
    }
}
