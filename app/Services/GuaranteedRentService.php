<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\GuaranteedRentStatus;
use App\Models\GuaranteedRentEnquiry;
use App\Models\RentalContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class GuaranteedRentService
{
    public function submitEnquiry(int $userId, array $data): GuaranteedRentEnquiry
    {
        $expectedRent = (float) $data['expected_market_rent'];
        $suggestedOffer = round($expectedRent * 0.92, 2);

        return GuaranteedRentEnquiry::create([
            'user_id' => $userId,
            'ad_id' => $data['ad_id'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'property_address' => $data['property_address'],
            'expected_market_rent' => $expectedRent,
            'guaranteed_offer_rent' => $suggestedOffer,
            'management_fee_pct' => 10.00,
            'contract_months' => (int) ($data['contract_months'] ?? 12),
            'status' => GuaranteedRentStatus::Submitted->value,
        ]);
    }

    public function myEnquiries(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return GuaranteedRentEnquiry::query()
            ->where('user_id', $userId)
            ->with(['contract:id,contract_number,status'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function quoteOffer(int $enquiryId, float $guaranteedOfferRent, float $managementFeePct = 10.0, ?string $adminNotes = null): GuaranteedRentEnquiry
    {
        $enquiry = GuaranteedRentEnquiry::query()->findOrFail($enquiryId);
        $enquiry->update([
            'guaranteed_offer_rent' => $guaranteedOfferRent,
            'management_fee_pct' => $managementFeePct,
            'admin_notes' => $adminNotes,
            'status' => GuaranteedRentStatus::Quoted->value,
        ]);

        return $enquiry->fresh();
    }

    public function acceptOffer(int $userId, int $enquiryId): GuaranteedRentEnquiry
    {
        return DB::transaction(static function () use ($userId, $enquiryId): GuaranteedRentEnquiry {
            $enquiry = GuaranteedRentEnquiry::query()->findOrFail($enquiryId);

            if ((int) $enquiry->user_id !== $userId) {
                throw new AccessDeniedHttpException('غير مصرح لك بقبول هذا العرض.');
            }

            if ($enquiry->status !== GuaranteedRentStatus::Quoted && $enquiry->status !== GuaranteedRentStatus::Submitted) {
                throw new UnprocessableEntityHttpException('لا يمكن تفعيل هذا الطلب في حالته الحالية.');
            }

            $offerRent = (float) ($enquiry->guaranteed_offer_rent ?? round((float) $enquiry->expected_market_rent * 0.92, 2));

            $contract = RentalContract::create([
                'contract_type' => ContractType::GuaranteedRent->value,
                'ad_id' => $enquiry->ad_id,
                'landlord_id' => $userId,
                'tenant_id' => null,
                'billing_cycle' => 'monthly',
                'rent_amount' => $offerRent,
                'deposit_amount' => 0,
                'platform_fee_amount' => round($offerRent * ((float) $enquiry->management_fee_pct / 100), 2),
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonths(max(1, (int) $enquiry->contract_months))->toDateString(),
                'status' => ContractStatus::Active->value,
                'landlord_signed_at' => now(),
                'terms_snapshot' => [
                    'guaranteed_rent_enquiry_id' => $enquiry->id,
                    'expected_market_rent' => (float) $enquiry->expected_market_rent,
                    'guaranteed_offer_rent' => $offerRent,
                    'management_fee_pct' => (float) $enquiry->management_fee_pct,
                ],
            ]);

            $enquiry->update([
                'status' => GuaranteedRentStatus::Active->value,
                'contract_id' => $contract->id,
            ]);

            return $enquiry->fresh(['contract']);
        });
    }
}
