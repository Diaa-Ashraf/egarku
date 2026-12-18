<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (bool) ($user->getAttributes()['is_banned'] ?? $user->isBanned())) {
            $reason = trim((string) ($user->getAttributes()['ban_reason'] ?? ''));
            $message = $reason !== ''
                ? "تم إيقاف هذا الحساب من قبل الإدارة: {$reason}"
                : 'تم إيقاف هذا الحساب من قبل الإدارة بسبب مخالفة سياسات المنصة.';

            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return $next($request);
    }
}
