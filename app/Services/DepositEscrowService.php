<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DepositEscrowStatus;
use App\Models\DepositEscrow;
use App\Models\RentalContract;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DepositEscrowService
{
    public function openEscrow(int $userId, int $contractId, float $depositAmount): DepositEscrow
    {
        $contract = RentalContract::query()->findOrFail($contractId);

        if ((int) $contract->landlord_id !== $userId && (int) $contract->tenant_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بفتح ضمان تأمين لهذا العقد.');
        }

        $protectionFee = round($depositAmount * 0.02, 2);

        return DepositEscrow::create([
            'contract_id' => $contract->id,
            'landlord_id' => $contract->landlord_id,
            'tenant_id' => $contract->tenant_id,
            'deposit_amount' => $depositAmount,
            'protection_fee_amount' => $protectionFee,
            'held_amount' => 0,
            'status' => DepositEscrowStatus::PendingFunding->value,
        ]);
    }

    public function fundEscrow(int $userId, int $escrowId): DepositEscrow
    {
        $escrow = DepositEscrow::query()->findOrFail($escrowId);

        if ((int) $escrow->tenant_id !== $userId) {
            throw new AccessDeniedHttpException('المستأجر فقط يودع مبلغ التأمين.');
        }

        $escrow->update([
            'held_amount' => $escrow->deposit_amount,
            'status' => DepositEscrowStatus::Held->value,
            'funded_at' => now(),
        ]);

        return $escrow->fresh();
    }

    public function submitInspection(int $userId, int $escrowId, string $phase, array $photos): DepositEscrow
    {
        $escrow = DepositEscrow::query()->findOrFail($escrowId);

        if ((int) $escrow->landlord_id !== $userId && (int) $escrow->tenant_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك برفع صور المعاينة.');
        }

        $column = $phase === 'checkout' ? 'checkout_photos' : 'checkin_photos';
        $updates = [$column => $photos];

        if ($phase === 'checkout' && $escrow->status === DepositEscrowStatus::Held) {
            $updates['status'] = DepositEscrowStatus::InspectionPending->value;
        }

        $escrow->update($updates);

        return $escrow->fresh();
    }

    public function resolveEscrow(int $escrowId, float $deductForLandlord = 0.0, ?string $notes = null): DepositEscrow
    {
        return DB::transaction(static function () use ($escrowId, $deductForLandlord, $notes): DepositEscrow {
            $escrow = DepositEscrow::query()->findOrFail($escrowId);
            $held = (float) $escrow->held_amount;

            if ($held <= 0) {
                throw new UnprocessableEntityHttpException('لا يوجد مبلغ تأمين مودع للتسوية.');
            }

            $deducted = max(0.0, min($held, round($deductForLandlord, 2)));
            $released = round($held - $deducted, 2);

            $escrow->update([
                'released_to_tenant_amount' => $released,
                'deducted_for_landlord_amount' => $deducted,
                'resolution_notes' => $notes,
                'status' => $deducted > 0 ? DepositEscrowStatus::PartiallyReleased->value : DepositEscrowStatus::Released->value,
                'resolved_at' => now(),
            ]);

            return $escrow->fresh();
        });
    }
}
