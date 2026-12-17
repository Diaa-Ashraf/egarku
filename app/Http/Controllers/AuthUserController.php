<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Traits\ApiResponse;
use App\Traits\AuthUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthUserController extends Controller
{
    use ApiResponse, AuthUser;

    // POST /api/auth/register
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->registerUser($request->validated());

        return $this->created($result, 'تم التسجيل بنجاح');
    }

    // POST /api/auth/login
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->loginUser($request->validated());

        return $this->success($result, 'تم تسجيل الدخول بنجاح');
    }

    // POST /api/auth/logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(message: 'تم تسجيل الخروج');
    }

    // GET /api/auth/me
    public function me(Request $request): JsonResponse
    {
        return $this->success(
            $this->formatUser($request->user())
        );
    }

    // POST /api/auth/forgot-password
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        if (in_array((string) config('mail.default'), ['log', 'array'], true) && ! app()->runningUnitTests()) {
            return $this->error(
                'خدمة إرسال البريد الإلكتروني غير مفعلة حالياً على السيرفر. يرجى التواصل مع الدعم الفني لاستعادة كلمة المرور.',
                503
            );
        }

        $this->sendPasswordResetLink((string) $request->validated('email'));

        return $this->success(
            message: 'إذا كان البريد الإلكتروني مسجلاً لدينا، تم إرسال رابط استعادة كلمة المرور إليه.'
        );
    }

    // POST /api/auth/reset-password
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->resetUserPassword($request->validated());

        return $this->success(
            message: 'تم تعيين كلمة المرور الجديدة بنجاح، يمكنك تسجيل الدخول الآن.'
        );
    }
}
