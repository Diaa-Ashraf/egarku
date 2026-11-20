<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\StoreVerificationRequest;
use App\Services\VerificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationRequestController extends Controller
{
    use ApiResponse;

    public function __construct(
        private VerificationService $verificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $requests = $this->verificationService->listForUser((int) auth()->id(), $perPage);

        return $this->paginated($requests);
    }

    public function store(StoreVerificationRequest $request): JsonResponse
    {
        try {
            $verificationRequest = $this->verificationService->submit(
                $request->validated(),
                (int) auth()->id()
            );

            return $this->created($verificationRequest, 'تم إرسال طلب التوثيق بنجاح وجارٍ مراجعته');
        } catch (\Exception $e) {
            $code = in_array($e->getCode(), [400, 401, 403, 404, 422, 500], true) ? $e->getCode() : 400;

            return $this->error($e->getMessage(), $code);
        }
    }
}
