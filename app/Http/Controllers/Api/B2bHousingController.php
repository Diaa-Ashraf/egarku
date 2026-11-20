<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\B2b\PayCorporateInvoiceRequest;
use App\Http\Requests\B2b\RegisterCorporateAccountRequest;
use App\Http\Requests\B2b\StoreHousingRequest;
use App\Services\B2bHousingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class B2bHousingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly B2bHousingService $b2bHousingService,
    ) {}

    public function myAccounts(Request $request): JsonResponse
    {
        $accounts = $this->b2bHousingService->myAccounts((int) $request->user()->id);

        return $this->success($accounts, 'تم جلب حسابات الشركات بنجاح.');
    }

    public function registerCompany(RegisterCorporateAccountRequest $request): JsonResponse
    {
        $account = $this->b2bHousingService->registerCompany(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($account, 'تم تسجيل حساب الشركة بنجاح وهو قيد المراجعة والتوثيق.');
    }

    public function storeRequest(StoreHousingRequest $request): JsonResponse
    {
        $housingRequest = $this->b2bHousingService->createHousingRequest(
            (int) $request->user()->id,
            $request->validated()
        );

        return $this->created($housingRequest, 'تم إرسال طلب سكن الشركة بنجاح.');
    }

    public function requests(Request $request, int $accountId): JsonResponse
    {
        $requests = $this->b2bHousingService->myHousingRequests(
            (int) $request->user()->id,
            $accountId,
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($requests);
    }

    public function invoices(Request $request, int $accountId): JsonResponse
    {
        $invoices = $this->b2bHousingService->myInvoices(
            (int) $request->user()->id,
            $accountId,
            (int) $request->integer('per_page', 15)
        );

        return $this->paginated($invoices);
    }

    public function showInvoice(Request $request, int $invoiceId): JsonResponse
    {
        $invoice = $this->b2bHousingService->showInvoice((int) $request->user()->id, $invoiceId);

        return $this->success($invoice, 'تم جلب تفاصيل الفاتورة بنجاح.');
    }

    public function payInvoice(PayCorporateInvoiceRequest $request, int $invoiceId): JsonResponse
    {
        $result = $this->b2bHousingService->initiateInvoicePayment(
            (int) $request->user()->id,
            $invoiceId,
            $request->validated('method')
        );

        return $this->success($result, 'تم إنشاء طلب سداد الفاتورة بنجاح.');
    }
}
