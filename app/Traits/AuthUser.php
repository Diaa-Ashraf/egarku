<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

trait AuthUser
{
    protected function registerUser(array $data): array
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'is_expat' => $data['is_expat'] ?? false,
                'nationality' => $data['nationality'] ?? null,
                'city_id' => $data['city_id'] ?? null,
            ]);

            if (! empty($data['is_vendor'])) {
                VendorProfile::create([
                    'user_id' => $user->id,
                    'marketplace_id' => $data['marketplace_id'],
                    'vendor_type' => $data['vendor_type'],
                    'advertiser_role' => $data['advertiser_role'] ?? 'owner',
                    'display_name' => $data['display_name'],
                    'whatsapp' => $data['whatsapp'] ?? null,
                    'company_name' => $data['company_name'] ?? null,
                ]);
                Cache::forget("vendor_profile_{$user->id}");
                $user->assignRole('vendor');
            } else {
                $user->assignRole('user');
            }

            return $user;
        });

        return [
            'token' => $user->createToken('api')->plainTextToken,
            'user' => $this->formatUser($user),
        ];
    }

    protected function loginUser(array $data): array
    {
        $user = User::where('phone', $data['login'])
            ->orWhere('email', $data['login'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['بيانات الدخول غير صحيحة'],
            ]);
        }

        if ($user->isBanned()) {
            $reason = trim((string) ($user->getAttributes()['ban_reason'] ?? ''));
            throw ValidationException::withMessages([
                'login' => [$reason !== ''
                    ? "تم إيقاف هذا الحساب من قبل الإدارة: {$reason}"
                    : 'تم إيقاف هذا الحساب لمخالفة سياسات المنصة.'],
            ]);
        }

        $user->tokens()->delete();

        return [
            'token' => $user->createToken('api')->plainTextToken,
            'user' => $this->formatUser($user),
        ];
    }

    protected function formatUser(User $user): array
    {
        $user->loadMissing('city:id,name', 'roles:id,name');

        $vendor = Cache::remember(
            "vendor_profile_{$user->id}",
            now()->addMinutes(5),
            fn () => $user->vendorProfile?->load('marketplace:id,name,slug', 'activeSubscription.plan')
        );

        return [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'avatar_url' => $user->avatar_url,
            'is_expat' => $user->is_expat,
            'nationality' => $user->nationality,
            'city_id' => $user->city_id,
            'city' => $user->city,
            'account_type' => $vendor ? 'vendor' : 'user',
            'roles' => $user->getRoleNames()->values()->all(),
            'vendor_profile' => $vendor,
        ];
    }

    protected function sendPasswordResetLink(string $email): void
    {
        try {
            Password::sendResetLink(['email' => $email]);
        } catch (TransportExceptionInterface $e) {
            Log::warning('Password reset email transport failed: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resetUserPassword(array $data): void
    {
        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
                'token' => $data['token'],
            ],
            static function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => ['رابط استعادة كلمة المرور غير صالح أو منتهي الصلاحية.'],
            ]);
        }
    }
}
