<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractPaymentStatus;
use App\Enums\ContractStatus;
use App\Enums\CreditScoreEventType;
use App\Models\ContractPayment;
use App\Models\RentalContract;
use App\Models\UserNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ContractService
{
    public function __construct(
        private readonly CreditScoreService $creditScoreService,
    ) {}

    public function myContracts(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return RentalContract::query()
            ->where(static function ($q) use ($userId): void {
                $q->where('landlord_id', $userId)
                    ->orWhere('tenant_id', $userId);
            })
            ->with([
                'ad:id,title,share_slug,area_id',
                'landlord:id,name,phone',
                'tenant:id,name,phone',
                'payments:id,contract_id,payment_type,due_date,amount,paid_amount,status,paid_at,days_late,transaction_id',
                'payments.transaction:id,status,method',
            ])
            ->select([
                'id',
                'contract_number',
                'contract_type',
                'ad_id',
                'landlord_id',
                'tenant_id',
                'billing_cycle',
                'rent_amount',
                'deposit_amount',
                'platform_fee_amount',
                'start_date',
                'end_date',
                'status',
                'landlord_signed_at',
                'tenant_signed_at',
                'created_at',
            ])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function showContract(int $userId, int $contractId): RentalContract
    {
        $contract = RentalContract::query()
            ->with([
                'ad:id,title,share_slug,area_id',
                'landlord:id,name,phone',
                'tenant:id,name,phone',
                'payments',
            ])
            ->findOrFail($contractId);

        $this->authorizeParticipant($contract, $userId);

        return $contract;
    }

    public function signContract(int $userId, int $contractId): RentalContract
    {
        return DB::transaction(function () use ($userId, $contractId): RentalContract {
            $contract = RentalContract::query()->findOrFail($contractId);
            $this->authorizeParticipant($contract, $userId);

            if ($contract->status === ContractStatus::Terminated || $contract->status === ContractStatus::Completed) {
                throw new UnprocessableEntityHttpException('لا يمكن توقيع هذا العقد في حالته الحالية.');
            }

            $updates = [];
            if ((int) $contract->landlord_id === $userId && $contract->landlord_signed_at === null) {
                $updates['landlord_signed_at'] = now();
            }
            if ((int) $contract->tenant_id === $userId && $contract->tenant_signed_at === null) {
                $updates['tenant_signed_at'] = now();
            }

            if ($updates !== []) {
                $contract->update($updates);
                $contract->refresh();
            }

            if ($contract->landlord_signed_at !== null && $contract->tenant_signed_at !== null && $contract->status === ContractStatus::PendingSignatures) {
                $nextStatus = $this->hasUnpaidRequiredPayments($contract)
                    ? ContractStatus::PendingPayment->value
                    : ContractStatus::Active->value;
                $contract->update(['status' => $nextStatus]);
            }

            return $contract->fresh(['payments', 'ad:id,title,share_slug']);
        });
    }

    public function markPaymentPaid(
        int $paymentId,
        ?int $transactionId = null,
        ?float $paidAmount = null,
        ?int $actorUserId = null,
        ?string $notes = null
    ): ContractPayment {
        return DB::transaction(function () use ($paymentId, $transactionId, $paidAmount, $actorUserId, $notes): ContractPayment {
            $payment = ContractPayment::query()->with('contract')->findOrFail($paymentId);
            $contract = $payment->contract;

            if ($actorUserId !== null && (int) $contract->landlord_id !== $actorUserId && (int) $payment->payer_id !== $actorUserId) {
                throw new AccessDeniedHttpException('غير مصرح لك بتحديث هذه الدفعة.');
            }

            if ($payment->status === ContractPaymentStatus::Paid) {
                return $payment;
            }

            $now = now();
            $daysLate = $payment->due_date && $now->startOfDay()->greaterThan($payment->due_date->startOfDay())
                ? (int) $payment->due_date->startOfDay()->diffInDays($now->startOfDay())
                : 0;

            $payment->update([
                'status' => ContractPaymentStatus::Paid->value,
                'paid_amount' => $paidAmount ?? $payment->amount,
                'paid_at' => $now,
                'days_late' => $daysLate,
                'transaction_id' => $transactionId ?? $payment->transaction_id,
                'notes' => $notes ?? $payment->notes,
            ]);

            if ($contract->tenant_id) {
                $eventType = $daysLate > 3
                    ? CreditScoreEventType::LatePayment
                    : CreditScoreEventType::OnTimePayment;

                $this->creditScoreService->recordEvent(
                    (int) $contract->tenant_id,
                    $eventType,
                    reference: $payment,
                    reason: $daysLate > 3
                        ? "سداد دفعة عقد رقم {$contract->contract_number} متأخراً بـ {$daysLate} يوم"
                        : "سداد دفعة عقد رقم {$contract->contract_number} في الموعد",
                    createdBy: $actorUserId
                );
            }

            if (
                in_array($contract->status, [ContractStatus::PendingPayment, ContractStatus::PendingSignatures], true)
                && $contract->landlord_signed_at !== null
                && $contract->tenant_signed_at !== null
                && ! $this->hasUnpaidRequiredPayments($contract)
            ) {
                $contract->update(['status' => ContractStatus::Active->value]);
            }

            return $payment->fresh();
        });
    }

    public function completeContract(int $userId, int $contractId): RentalContract
    {
        return DB::transaction(function () use ($userId, $contractId): RentalContract {
            $contract = RentalContract::query()->findOrFail($contractId);
            $this->authorizeParticipant($contract, $userId);

            if ($contract->status === ContractStatus::Completed) {
                return $contract;
            }

            $hasUnpaid = $contract->payments()
                ->where('status', '!=', ContractPaymentStatus::Paid->value)
                ->exists();

            if ($contract->status !== ContractStatus::Active || $hasUnpaid) {
                throw new UnprocessableEntityHttpException('لا يمكن إتمام العقد قبل تفعيله وسداد كافة الدفعات المستحقة.');
            }

            $contract->update(['status' => ContractStatus::Completed->value]);

            if ($contract->tenant_id) {
                $this->creditScoreService->recordEvent(
                    (int) $contract->tenant_id,
                    CreditScoreEventType::ContractCompleted,
                    reference: $contract,
                    reason: "إتمام عقد الإيجار رقم {$contract->contract_number} بنجاح",
                    createdBy: $userId
                );

                UserNotification::create([
                    'user_id' => $contract->tenant_id,
                    'type' => UserNotification::TYPE_REVIEW_REQUEST,
                    'title' => 'قيّم تجربتك بعد انتهاء العقد',
                    'body' => "تم إتمام العقد رقم {$contract->contract_number}. شارك تقييمك للمالك والوحدة.",
                    'data' => ['contract_id' => $contract->id],
                ]);
            }

            if ($contract->landlord_id) {
                $this->creditScoreService->recordEvent(
                    (int) $contract->landlord_id,
                    CreditScoreEventType::ContractCompleted,
                    reference: $contract,
                    reason: "إتمام عقد الإيجار رقم {$contract->contract_number} بنجاح",
                    createdBy: $userId
                );

                UserNotification::create([
                    'user_id' => $contract->landlord_id,
                    'type' => UserNotification::TYPE_REVIEW_REQUEST,
                    'title' => 'قيّم المستأجر بعد انتهاء العقد',
                    'body' => "تم إتمام العقد رقم {$contract->contract_number}. تقييمك يساعد في بناء سجل الثقة.",
                    'data' => ['contract_id' => $contract->id],
                ]);
            }

            return $contract->fresh(['payments']);
        });
    }

    private function authorizeParticipant(RentalContract $contract, int $userId): void
    {
        if ((int) $contract->landlord_id !== $userId && (int) $contract->tenant_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بالوصول إلى هذا العقد.');
        }
    }

    private function hasUnpaidRequiredPayments(RentalContract $contract): bool
    {
        return $contract->payments()
            ->whereIn('payment_type', ['rent', 'fee'])
            ->where('status', '!=', ContractPaymentStatus::Paid->value)
            ->exists();
    }
}
