<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contract\RecordContractPaymentRequest;
use App\Services\ContractService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ContractService $contractService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $contracts = $this->contractService->myContracts(
            (int) $request->user()->id,
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($contracts, 'تم جلب عقود الإيجار بنجاح.');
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
