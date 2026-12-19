<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UserDeviceToken;
use App\Support\CacheVersion;
use Illuminate\Support\Facades\DB;

class PushSubscriptionService
{
    /**
     * Register or update an FCM device token for the authenticated user.
     */
    public function storeToken(int $userId, string $token, string $platform = 'web', ?string $deviceLabel = null): UserDeviceToken
    {
        $cleanToken = trim($token);

        return DB::transaction(static function () use ($userId, $cleanToken, $platform, $deviceLabel): UserDeviceToken {
            $existing = UserDeviceToken::query()
                ->select(['id', 'user_id', 'token'])
                ->where('token', $cleanToken)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update([
                    'user_id' => $userId,
                    'platform' => $platform,
                    'device_label' => $deviceLabel !== null ? trim($deviceLabel) : null,
                    'last_used_at' => now(),
                ]);

                return $existing->refresh();
            }

            return UserDeviceToken::create([
                'user_id' => $userId,
                'token' => $cleanToken,
                'platform' => $platform,
                'device_label' => $deviceLabel !== null ? trim($deviceLabel) : null,
                'last_used_at' => now(),
            ]);
        });
    }

    /**
     * Remove a device token owned by the given user.
     */
    public function deleteToken(int $userId, string $token): bool
    {
        $deleted = UserDeviceToken::query()
            ->where('user_id', $userId)
            ->where('token', trim($token))
            ->delete();

        if ($deleted > 0) {
            CacheVersion::bump("fcm_tokens_u{$userId}");

            return true;
        }

        return false;
    }

    /**
     * Return cached device tokens for a user (explicit columns only).
     *
     * @return list<array{id: int, token: string, platform: string}>
     */
    public function getTokensForUser(int $userId): array
    {
        return CacheVersion::remember(
            "fcm_tokens_u{$userId}",
            'list',
            ['user_id' => $userId],
            600,
            static function () use ($userId): array {
                return UserDeviceToken::query()
                    ->where('user_id', $userId)
                    ->select(['id', 'token', 'platform'])
                    ->orderByDesc('last_used_at')
                    ->limit(10)
                    ->get()
                    ->map(static fn (UserDeviceToken $row): array => [
                        'id' => (int) $row->id,
                        'token' => (string) $row->token,
                        'platform' => (string) $row->platform,
                    ])
                    ->all();
            }
        );
    }

    /**
     * Remove expired or invalid FCM tokens returned by Firebase.
     *
     * @param  list<string>  $tokens
     */
    public function pruneTokens(array $tokens, int $userId): void
    {
        if ($tokens === []) {
            return;
        }

        UserDeviceToken::query()
            ->where('user_id', $userId)
            ->whereIn('token', $tokens)
            ->delete();

        CacheVersion::bump("fcm_tokens_u{$userId}");
    }
}
