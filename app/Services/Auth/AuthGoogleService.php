<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use App\Traits\AuthUser;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthGoogleService
{
    use AuthUser;

    /**
     * Get Google OAuth redirect authorization URL.
     *
     * @throws Exception
     */
    public function getAuthUrl(): string
    {
        return $this->googleDriver()
            ->redirect()
            ->getTargetUrl();
    }

    /**
     * Handle callback from Google OAuth and authenticate or register the user.
     *
     * @throws Exception
     */
    public function handleCallback(): array
    {
        try {
            $googleUser = $this->googleDriver()->user();
        } catch (Exception $e) {
            throw new Exception('فشل الاتصال بخدمة جوجل أو تم إلغاء الإذن من المستخدم: '.$e->getMessage(), 400);
        }

        $googleId = (string) $googleUser->getId();
        $email = $googleUser->getEmail();
        $name = $googleUser->getName() ?: 'مستخدم إيجاركو';
        $avatar = $googleUser->getAvatar();

        if (empty($email)) {
            throw new Exception('تعذر الحصول على البريد الإلكتروني من حساب جوجل.', 422);
        }

        $user = DB::transaction(function () use ($googleId, $email, $name, $avatar): User {
            // 1. Check if user already exists by google_id
            $existingUser = User::where('google_id', $googleId)->first();

            if ($existingUser) {
                // If avatar is missing, update with latest Google avatar
                if (empty($existingUser->avatar) && ! empty($avatar)) {
                    $existingUser->update(['avatar' => $avatar]);
                }

                return $existingUser;
            }

            // 2. Check if user exists with the same email
            $userByEmail = User::where('email', $email)->first();

            if ($userByEmail) {
                $userByEmail->update([
                    'google_id' => $googleId,
                    'avatar' => $userByEmail->avatar ?: $avatar,
                    'email_verified_at' => $userByEmail->email_verified_at ?: now(),
                ]);

                return $userByEmail;
            }

            // 3. Create a brand new user
            $newUser = User::create([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'password' => Hash::make(Str::random(32)),
                'email_verified_at' => now(),
                'is_expat' => false,
            ]);

            $newUser->assignRole('user');

            return $newUser;
        });

        if ($user->isBanned()) {
            $reason = trim((string) ($user->getAttributes()['ban_reason'] ?? ''));

            throw new Exception(
                $reason !== '' ? "تم إيقاف هذا الحساب من قبل الإدارة: {$reason}" : 'تم إيقاف هذا الحساب لمخالفة سياسات المنصة.',
                403
            );
        }

        // Revoke previous tokens or generate fresh token
        $user->tokens()->delete();
        $token = $user->createToken('google-auth')->plainTextToken;

        return [
            'token' => $token,
            'user' => $this->formatUser($user),
        ];
    }

    /**
     * Build configured stateless Google Socialite driver with dynamic redirect fallback.
     *
     * @throws Exception
     */
    private function googleDriver(): \Laravel\Socialite\Two\AbstractProvider
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        if (empty($clientId) || empty($clientSecret)) {
            throw new Exception('إعدادات تسجيل الدخول بواسطة جوجل غير مكتملة في الخادم (Client ID / Secret مفقود).', 422);
        }

        $redirectUri = config('services.google.redirect') ?: url('/api/auth/google/callback');

        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver
            ->stateless()
            ->redirectUrl($redirectUri);
    }
}
