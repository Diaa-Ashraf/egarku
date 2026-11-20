<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Phase2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Phase2\OpenDepositEscrowRequest;
use App\Services\DepositEscrowService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepositEscrowController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly DepositEscrowService $depositEscrowService,
    ) {}

    public function store(OpenDepositEscrowRequest $request): JsonResponse
    {
        $escrow = $this->depositEscrowService->openEscrow(
            (int) $request->user()->id,
            (int) $request->validated('contract_id'),
            (float) $request->validated('deposit_amount')
        );

        return $this->created($escrow, 'تم فتح حساب ضمان التأمين بنجاح.');
    }

    public function fund(Request $request, int $id): JsonResponse
    {
        $escrow = $this->depositEscrowService->fundEscrow((int) $request->user()->id, $id);

        return $this->success($escrow, 'تم إيداع مبلغ التأمين في الضمان بنجاح.');
    }

    public function inspection(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'phase' => ['required', 'in:checkin,checkout'],
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['string', 'max:500'],
        ]);

        $escrow = $this->depositEscrowService->submitInspection(
            (int) $request->user()->id,
            $id,
            $validated['phase'],
            $validated['photos']
        );

        return $this->success($escrow, 'تم توثيق صور المعاينة بنجاح.');
    }
}
