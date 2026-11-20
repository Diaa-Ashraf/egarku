<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\LeaseTransferStatus;
use App\Models\LeaseTransferListing;
use App\Models\RentalContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class LeaseTransferService
{
    public function browseListings(int $perPage = 15): LengthAwarePaginator
    {
        return LeaseTransferListing::query()
            ->where('status', LeaseTransferStatus::Listed->value)
            ->with(['seller:id,name', 'ad:id,title,slug'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function createListing(int $sellerId, array $data): LeaseTransferListing
    {
        $monthlyRent = (float) $data['monthly_rent'];
        $remainingMonths = (int) $data['remaining_months'];
        $remainingValue = $monthlyRent * $remainingMonths;
        $sellerFee = max(500.0, round($remainingValue * 0.05, 2));

        return LeaseTransferListing::create([
            'seller_user_id' => $sellerId,
            'ad_id' => $data['ad_id'] ?? null,
            'original_contract_id' => $data['original_contract_id'] ?? null,
            'title' => $data['title'],
            'monthly_rent' => $monthlyRent,
            'remaining_months' => $remainingMonths,
            'deposit_to_transfer' => (float) ($data['deposit_to_transfer'] ?? 0),
            'seller_fee_amount' => $sellerFee,
            'status' => LeaseTransferStatus::Listed->value,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function requestTransfer(int $buyerId, int $listingId): LeaseTransferListing
    {
        $listing = LeaseTransferListing::query()->findOrFail($listingId);

        if ((int) $listing->seller_user_id === $buyerId) {
            throw new UnprocessableEntityHttpException('لا يمكنك طلب نقل عقد خاص بك.');
        }

        if ($listing->status !== LeaseTransferStatus::Listed) {
            throw new UnprocessableEntityHttpException('هذا العرض غير متاح للنقل حالياً.');
        }

        $listing->update([
            'buyer_user_id' => $buyerId,
            'status' => LeaseTransferStatus::PendingLandlordApproval->value,
        ]);

        return $listing->fresh();
    }

    public function completeTransfer(int $actorId, int $listingId): LeaseTransferListing
    {
        return DB::transaction(static function () use ($actorId, $listingId): LeaseTransferListing {
            $listing = LeaseTransferListing::query()->with('originalContract')->findOrFail($listingId);

            if ($listing->status !== LeaseTransferStatus::PendingLandlordApproval) {
                throw new UnprocessableEntityHttpException('لا يمكن إتمام النقل قبل طلب المستأجر البديل.');
            }

            $landlordId = $listing->originalContract?->landlord_id ?? $actorId;

            if ((int) $landlordId !== $actorId && (int) $listing->seller_user_id !== $actorId) {
                throw new AccessDeniedHttpException('غير مصرح لك باعتماد نقل هذا العقد.');
            }

            $newContract = RentalContract::create([
                'contract_type' => ContractType::LeaseTransfer->value,
                'ad_id' => $listing->ad_id,
                'landlord_id' => $landlordId,
                'tenant_id' => $listing->buyer_user_id,
                'billing_cycle' => 'monthly',
                'rent_amount' => $listing->monthly_rent,
                'deposit_amount' => $listing->deposit_to_transfer,
                'platform_fee_amount' => $listing->seller_fee_amount,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(max(1, (int) $listing->remaining_months))->toDateString(),
                'status' => ContractStatus::Active->value,
                'landlord_signed_at' => now(),
                'tenant_signed_at' => now(),
                'terms_snapshot' => [
                    'lease_transfer_listing_id' => $listing->id,
                    'previous_tenant_id' => $listing->seller_user_id,
                ],
            ]);

            if ($listing->originalContract) {
                $listing->originalContract->update(['status' => ContractStatus::Transferred->value]);
            }

            $listing->update([
                'new_contract_id' => $newContract->id,
                'landlord_approved_at' => now(),
                'status' => LeaseTransferStatus::Completed->value,
            ]);

            return $listing->fresh(['newContract']);
        });
    }
}
