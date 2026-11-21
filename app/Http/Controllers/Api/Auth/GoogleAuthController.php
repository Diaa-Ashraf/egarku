<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthGoogleService;
use App\Traits\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthGoogleService $googleService
    ) {}

    /**
     * Return Google OAuth redirect authorization URL.
     * GET /api/auth/google/url
     */
    public function getAuthUrl(): JsonResponse
    {
        try {
            $url = $this->googleService->getAuthUrl();

            return $this->success(['url' => $url]);
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * Direct browser redirect to Google.
     * GET /api/auth/google/redirect
     */
    public function redirect(): RedirectResponse|JsonResponse
    {
        try {
            $url = $this->googleService->getAuthUrl();

            return redirect()->away($url);
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * Handle callback from Google OAuth.
     * GET /api/auth/google/callback
     */
    public function callback(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $result = $this->googleService->handleCallback();

            // If client expects JSON response
            if ($request->wantsJson()) {
                return $this->success($result, 'تم تسجيل الدخول بنجاح عبر جوجل');
            }

            // Redirect back to React SPA frontend with token
            $frontendCallbackUrl = url('/auth/callback').'?token='.urlencode($result['token']);

            return redirect()->to($frontendCallbackUrl);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return $this->error($e->getMessage(), 400);
            }

            $frontendErrorUrl = url('/auth/callback').'?error='.urlencode($e->getMessage());

            return redirect()->to($frontendErrorUrl);
        }
    }
}
