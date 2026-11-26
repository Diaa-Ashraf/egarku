<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\CorporateAccountStatus;
use App\Enums\CorporateBillingCycle;
use App\Enums\CorporateInvoiceStatus;
use App\Enums\CorporateRequestStatus;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Ad;
use App\Models\CorporateAccount;
use App\Models\CorporateHousingRequest;
use App\Models\CorporateInvoice;
use App\Models\CorporateInvoiceItem;
use App\Models\CorporateUnitAllocation;
use App\Models\RentalContract;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class B2bHousingService
{
    public function __construct(
        private readonly PaymentServiceInterface $paymentService,
    ) {}

    public function registerCompany(int $userId, array $data): CorporateAccount
    {
        return DB::transaction(static function () use ($userId, $data): CorporateAccount {
            return CorporateAccount::create([
                'owner_user_id' => $userId,
                'company_name' => $data['company_name'],
                'commercial_register' => $data['commercial_register'] ?? null,
                'tax_number' => $data['tax_number'] ?? null,
                'industry' => $data['industry'] ?? null,
                'contact_person' => $data['contact_person'],
                'contact_phone' => $data['contact_phone'],
                'contact_email' => $data['contact_email'],
                'billing_email' => $data['billing_email'] ?? $data['contact_email'],
                'billing_address' => $data['billing_address'] ?? null,
                'payment_terms_days' => (int) ($data['payment_terms_days'] ?? 15),
                'status' => CorporateAccountStatus::PendingVerification->value,
            ]);
        });
    }

    public function myAccounts(int $userId): Collection
    {
        return CorporateAccount::query()
            ->where('owner_user_id', $userId)
            ->withCount(['housingRequests', 'allocations', 'invoices'])
            ->orderByDesc('id')
            ->get();
    }

    public function verifyCompany(int $accountId, ?int $adminId = null, float $creditLimit = 0): CorporateAccount
    {
        $account = CorporateAccount::query()->findOrFail($accountId);

        $account->update([
            'status' => CorporateAccountStatus::Active->value,
            'verified_at' => now(),
            'verified_by' => $adminId,
            'credit_limit' => $creditLimit > 0 ? $creditLimit : $account->credit_limit,
        ]);

        UserNotification::create([
            'user_id' => $account->owner_user_id,
            'type' => UserNotification::TYPE_VERIFICATION_UPDATE,
            'title' => 'تم تفعيل حساب الشركة',
            'body' => "تم توثيق وتفعيل حساب شركة {$account->company_name} لطلبات سكن الشركات.",
            'data' => ['corporate_account_id' => $account->id],
        ]);

        return $account->fresh();
    }

    public function createHousingRequest(int $userId, array $data): CorporateHousingRequest
    {
        $account = CorporateAccount::query()->findOrFail((int) $data['corporate_account_id']);

        if ((int) $account->owner_user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بتقديم طلب باسم هذه الشركة.');
        }

        if ($account->status !== CorporateAccountStatus::Active) {
            throw new UnprocessableEntityHttpException('يجب توثيق وتفعيل حساب الشركة أولاً قبل تقديم طلبات السكن.');
        }

        return CorporateHousingRequest::create([
            'corporate_account_id' => $account->id,
            'title' => $data['title'],
            'purpose' => $data['purpose'] ?? 'employee_housing',
            'city_id' => $data['city_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'units_needed' => (int) ($data['units_needed'] ?? 1),
            'occupants_count' => (int) ($data['occupants_count'] ?? 1),
            'billing_cycle' => $data['billing_cycle'] ?? CorporateBillingCycle::Monthly->value,
            'duration_weeks' => $data['duration_weeks'] ?? null,
            'duration_months' => $data['duration_months'] ?? null,
            'move_in_date' => $data['move_in_date'],
            'budget_per_unit' => $data['budget_per_unit'] ?? null,
            'furnished_required' => (bool) ($data['furnished_required'] ?? true),
            'notes' => $data['notes'] ?? null,
            'status' => CorporateRequestStatus::Submitted->value,
        ]);
    }

    public function myHousingRequests(int $userId, int $accountId, int $perPage = 15): LengthAwarePaginator
    {
        $account = CorporateAccount::query()->findOrFail($accountId);

        if ((int) $account->owner_user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض طلبات هذه الشركة.');
        }

        return CorporateHousingRequest::query()
            ->where('corporate_account_id', $accountId)
            ->with(['city:id,name', 'area:id,name', 'allocations.ad:id,title,share_slug'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function allocateUnit(
        int $requestId,
        int $adId,
        array $data,
        ?int $adminId = null
    ): CorporateUnitAllocation {
        return DB::transaction(function () use ($requestId, $adId, $data): CorporateUnitAllocation {
            $request = CorporateHousingRequest::query()->with('corporateAccount')->findOrFail($requestId);
            $ad = Ad::query()->findOrFail($adId);
            $account = $request->corporateAccount;

            $startDate = Carbon::parse($data['start_date'] ?? $request->move_in_date);
            $endDate = ! empty($data['end_date'])
                ? Carbon::parse($data['end_date'])
                : ($request->duration_weeks
                    ? $startDate->copy()->addWeeks((int) $request->duration_weeks)
                    : $startDate->copy()->addMonths(max(1, (int) ($request->duration_months ?? 3))));

            $billingCycle = (string) ($data['billing_cycle'] ?? ($request->billing_cycle instanceof \BackedEnum ? $request->billing_cycle->value : $request->billing_cycle));
            $rateAmount = (float) ($data['rate_amount'] ?? $ad->price);

            $contract = RentalContract::create([
                'contract_type' => ContractType::B2bCorporate->value,
                'ad_id' => $ad->id,
                'landlord_id' => $ad->user_id,
                'tenant_id' => $account->owner_user_id,
                'corporate_account_id' => $account->id,
                'billing_cycle' => $billingCycle,
                'rent_amount' => $rateAmount,
                'deposit_amount' => 0,
                'platform_fee_amount' => 0,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => ContractStatus::Active->value,
                'landlord_signed_at' => now(),
                'tenant_signed_at' => now(),
                'terms_snapshot' => [
                    'corporate_account_id' => $account->id,
                    'company_name' => $account->company_name,
                    'housing_request_id' => $request->id,
                    'billing_cycle' => $billingCycle,
                ],
            ]);

            $allocation = CorporateUnitAllocation::create([
                'corporate_account_id' => $account->id,
                'housing_request_id' => $request->id,
                'ad_id' => $ad->id,
                'contract_id' => $contract->id,
                'occupant_name' => $data['occupant_name'] ?? null,
                'occupant_phone' => $data['occupant_phone'] ?? null,
                'billing_cycle' => $billingCycle,
                'rate_amount' => $rateAmount,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'active',
            ]);

            $ad->update(['availability_status' => AvailabilityStatus::Rented->value]);
            $request->update(['status' => CorporateRequestStatus::Active->value]);

            UserNotification::create([
                'user_id' => $account->owner_user_id,
                'type' => UserNotification::TYPE_CONTRACT_UPDATE,
                'title' => 'تم تخصيص وحدة سكنية لشركتك',
                'body' => "تم تخصيص الوحدة \"{$ad->title}\" للطلب رقم {$request->request_number} وإصدار العقد {$contract->contract_number}.",
                'data' => [
                    'corporate_account_id' => $account->id,
                    'contract_id' => $contract->id,
                    'allocation_id' => $allocation->id,
                ],
            ]);

            return $allocation->fresh(['ad:id,title,share_slug', 'contract:id,contract_number,contract_type,status']);
        });
    }

    public function generateConsolidatedInvoice(
        int $accountId,
        ?Carbon $periodStart = null,
        ?Carbon $periodEnd = null,
        float $taxPct = 0.0
    ): CorporateInvoice {
        $account = CorporateAccount::query()->findOrFail($accountId);
        $start = ($periodStart ?? now()->startOfMonth())->copy()->startOfDay();
        $end = ($periodEnd ?? now()->endOfMonth())->copy()->endOfDay();

        $allocations = CorporateUnitAllocation::query()
            ->where('corporate_account_id', $accountId)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->with(['ad:id,title', 'contract:id,contract_number'])
            ->get();

        if ($allocations->isEmpty()) {
            throw new UnprocessableEntityHttpException('لا توجد وحدات مخصصة نشطة لإصدار فاتورة موحدة لها.');
        }

        return DB::transaction(function () use ($account, $allocations, $start, $end, $taxPct): CorporateInvoice {
            $subtotal = 0.0;
            $itemsPayload = [];

            foreach ($allocations as $allocation) {
                $cycle = $allocation->billing_cycle instanceof CorporateBillingCycle
                    ? $allocation->billing_cycle
                    : CorporateBillingCycle::tryFrom((string) $allocation->billing_cycle);

                $quantity = $cycle === CorporateBillingCycle::Weekly ? 4 : 1;
                $unitPrice = (float) $allocation->rate_amount;
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $itemsPayload[] = [
                    'allocation_id' => $allocation->id,
                    'contract_id' => $allocation->contract_id,
                    'description' => "إيجار وحدة: {$allocation->ad?->title} ({$allocation->contract?->contract_number})",
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $taxAmount = round($subtotal * ($taxPct / 100), 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $invoice = CorporateInvoice::create([
                'corporate_account_id' => $account->id,
                'billing_period_start' => $start->toDateString(),
                'billing_period_end' => $end->toDateString(),
                'due_date' => now()->addDays(max(1, (int) $account->payment_terms_days))->toDateString(),
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'status' => CorporateInvoiceStatus::Issued->value,
                'issued_at' => now(),
            ]);

            foreach ($itemsPayload as $item) {
                CorporateInvoiceItem::create(array_merge($item, [
                    'corporate_invoice_id' => $invoice->id,
                ]));
            }

            UserNotification::create([
                'user_id' => $account->owner_user_id,
                'type' => UserNotification::TYPE_B2B_INVOICE,
                'title' => 'صدرت الفاتورة الشهرية الموحدة',
                'body' => "صدرت الفاتورة رقم {$invoice->invoice_number} بإجمالي {$totalAmount} جنيه.",
                'data' => [
                    'corporate_invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                ],
            ]);

            return $invoice->fresh(['items']);
        });
    }

    public function myInvoices(int $userId, int $accountId, int $perPage = 15): LengthAwarePaginator
    {
        $account = CorporateAccount::query()->findOrFail($accountId);

        if ((int) $account->owner_user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض فواتير هذه الشركة.');
        }

        return CorporateInvoice::query()
            ->where('corporate_account_id', $accountId)
            ->withCount('items')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function showInvoice(int $userId, int $invoiceId): CorporateInvoice
    {
        $invoice = CorporateInvoice::query()
            ->with(['corporateAccount:id,owner_user_id,company_name', 'items'])
            ->findOrFail($invoiceId);

        if ((int) $invoice->corporateAccount->owner_user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض هذه الفاتورة.');
        }

        return $invoice;
    }

    public function initiateInvoicePayment(int $userId, int $invoiceId, string $method): array
    {
        $invoice = CorporateInvoice::query()->with('corporateAccount')->findOrFail($invoiceId);

        if ((int) $invoice->corporateAccount->owner_user_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بسداد هذه الفاتورة.');
        }

        if ($invoice->status === CorporateInvoiceStatus::Paid) {
            throw new UnprocessableEntityHttpException('هذه الفاتورة مدفوعة بالكامل بالفعل.');
        }

        $remaining = round((float) $invoice->total_amount - (float) $invoice->paid_amount, 2);
        $user = User::query()->findOrFail($userId);

        $transaction = DB::transaction(static function () use ($invoice, $user, $method, $remaining): Transaction {
            $transaction = Transaction::create([
                'vendor_profile_id' => $user->vendorProfile?->id,
                'user_id' => $user->id,
                'payable_type' => CorporateInvoice::class,
                'payable_id' => $invoice->id,
                'amount' => $remaining,
                'type' => 'b2b_invoice',
                'method' => $method,
                'status' => 'pending',
                'notes' => json_encode([
                    'corporate_invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                ]),
            ]);

            $invoice->update(['transaction_id' => $transaction->id]);

            return $transaction;
        });

        $checkout = $this->paymentService->initiatePolymorphicCheckout(
            $transaction,
            "فاتورة شركات {$invoice->invoice_number}",
            $user
        );

        return [
            'invoice' => $invoice->fresh(),
            'transaction' => $transaction,
            'checkout' => $checkout,
        ];
    }

    public function markInvoicePaid(int $invoiceId, ?int $transactionId = null, ?float $paidAmount = null): CorporateInvoice
    {
        return DB::transaction(static function () use ($invoiceId, $transactionId, $paidAmount): CorporateInvoice {
            $invoice = CorporateInvoice::query()->with('corporateAccount')->findOrFail($invoiceId);

            if ($invoice->status === CorporateInvoiceStatus::Paid) {
                return $invoice;
            }

            $applied = $paidAmount ?? (float) $invoice->total_amount;
            $newPaid = min((float) $invoice->total_amount, (float) $invoice->paid_amount + $applied);
            $isFullyPaid = $newPaid >= (float) $invoice->total_amount;

            $invoice->update([
                'paid_amount' => $newPaid,
                'status' => $isFullyPaid ? CorporateInvoiceStatus::Paid->value : CorporateInvoiceStatus::PartiallyPaid->value,
                'paid_at' => $isFullyPaid ? now() : null,
                'transaction_id' => $transactionId ?? $invoice->transaction_id,
            ]);

            if ($isFullyPaid && $invoice->corporateAccount) {
                UserNotification::create([
                    'user_id' => $invoice->corporateAccount->owner_user_id,
                    'type' => UserNotification::TYPE_PAYMENT_CONFIRMED,
                    'title' => 'تم تأكيد سداد فاتورة الشركة',
                    'body' => "تم تأكيد سداد الفاتورة رقم {$invoice->invoice_number} بنجاح.",
                    'data' => ['corporate_invoice_id' => $invoice->id],
                ]);
            }

            return $invoice->fresh(['items']);
        });
    }
}
