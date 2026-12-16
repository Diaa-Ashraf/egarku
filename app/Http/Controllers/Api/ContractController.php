<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contract\RecordContractPaymentRequest;
use App\Services\ContractService;
use App\Services\RoomRentalService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ContractService $contractService,
        private readonly RoomRentalService $roomRentalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $contracts = $this->contractService->myContracts(
            (int) $request->user()->id,
            (int) $request->integer('per_page', 15)
        );

        return response()->json([
            'status' => true,
            'data' => $contracts->items(),
            'payment_channels' => $this->roomRentalService->getManualPaymentChannels(),
            'meta' => [
                'current_page' => $contracts->currentPage(),
                'per_page' => $contracts->perPage(),
                'total' => $contracts->total(),
                'last_page' => $contracts->lastPage(),
            ],
            'links' => [
                'first' => $contracts->url(1),
                'last' => $contracts->url($contracts->lastPage()),
                'prev' => $contracts->previousPageUrl(),
                'next' => $contracts->nextPageUrl(),
            ],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $contract = $this->contractService->showContract((int) $request->user()->id, $id);

        return $this->success($contract, 'تم جلب تفاصيل العقد بنجاح.');
    }

    public function sign(Request $request, int $id): JsonResponse
    {
        $contract = $this->contractService->signContract((int) $request->user()->id, $id);

        return $this->success($contract, 'تم توقيع العقد بنجاح.');
    }

    public function markPaymentPaid(RecordContractPaymentRequest $request, int $paymentId): JsonResponse
    {
        $payment = $this->contractService->markPaymentPaid(
            paymentId: $paymentId,
            paidAmount: $request->filled('paid_amount') ? (float) $request->validated('paid_amount') : null,
            actorUserId: (int) $request->user()->id,
            notes: $request->validated('notes')
        );

        return $this->success($payment, 'تم تسجيل سداد الدفعة بنجاح.');
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $contract = $this->contractService->completeContract((int) $request->user()->id, $id);

        return $this->success($contract, 'تم إتمام العقد بنجاح.');
    }
}
