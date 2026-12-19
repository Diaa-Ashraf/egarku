<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FcmService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const OAUTH_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private bool $credentialsLoaded = false;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $credentialsCache = null;

    public function __construct(
        private readonly PushSubscriptionService $pushSubscriptionService,
    ) {}

    public function isConfigured(): bool
    {
        if (! (bool) config('services.fcm.enabled', false)) {
            return false;
        }

        $credentials = $this->loadCredentials();

        return $credentials !== null
            && ! empty($credentials['client_email'])
            && ! empty($credentials['private_key'])
            && $this->resolveProjectId($credentials) !== '';
    }

    /**
     * Send an FCM HTTP v1 notification to all registered devices for a user.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendToUser(
        int $userId,
        string $title,
        string $body,
        string $type,
        array $data = [],
        ?int $relatedId = null
    ): int {
        if (! $this->isConfigured()) {
            return 0;
        }

        $tokens = $this->pushSubscriptionService->getTokensForUser($userId);
        if ($tokens === []) {
            return 0;
        }

        $credentials = $this->loadCredentials();
        if ($credentials === null) {
            return 0;
        }

        $projectId = $this->resolveProjectId($credentials);
        $accessToken = $this->getAccessToken($credentials);
        if ($projectId === '' || $accessToken === null) {
            throw new RuntimeException('Unable to obtain Firebase OAuth2 access token.');
        }

        $targetPath = $this->resolveTargetPath($type, $data, $relatedId);
        $targetUrl = url($targetPath);
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $sentCount = 0;
        $staleTokens = [];
        $retriableError = null;

        foreach ($tokens as $tokenRow) {
            $token = (string) ($tokenRow['token'] ?? '');
            if ($token === '') {
                continue;
            }

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => [
                        'type' => $type,
                        'title' => $title,
                        'body' => $body,
                        'target_url' => $targetPath,
                        'related_id' => $relatedId !== null ? (string) $relatedId : '',
                    ],
                    'webpush' => [
                        'headers' => [
                            'Urgency' => 'high',
                        ],
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                            'icon' => url('/images/logo.webp'),
                            'badge' => url('/images/logo.webp'),
                            'dir' => 'rtl',
                            'lang' => 'ar',
                            'tag' => $relatedId !== null ? "{$type}_{$relatedId}" : $type,
                        ],
                        'fcm_options' => [
                            'link' => $targetUrl,
                        ],
                    ],
                ],
            ];

            try {
                $response = Http::withToken($accessToken)
                    ->timeout(15)
                    ->acceptJson()
                    ->post($endpoint, $payload);
            } catch (ConnectionException $e) {
                $retriableError = $e->getMessage();

                continue;
            }

            if ($response->successful()) {
                $sentCount++;

                continue;
            }

            $status = $response->status();
            $errorCode = $this->extractFcmErrorCode($response->json());
            if ($this->shouldPruneToken($status, $errorCode, (string) $response->body())) {
                $staleTokens[] = $token;

                continue;
            }

            Log::warning('FCM send failed', [
                'user_id' => $userId,
                'status' => $status,
                'error_code' => $errorCode,
            ]);

            if ($status === 429 || $status >= 500) {
                $retriableError = "FCM transient error (HTTP {$status}, {$errorCode})";
            }
        }

        if ($staleTokens !== []) {
            $this->pushSubscriptionService->pruneTokens($staleTokens, $userId);
        }

        if ($retriableError !== null && $sentCount === 0) {
            throw new RuntimeException($retriableError);
        }

        return $sentCount;
    }

    /**
     * Resolve a safe relative SPA route for a notification type matching resources/js/utils/notifications.js.
     *
     * @param  array<string, mixed>  $data
     */
    public function resolveTargetPath(string $type, array $data = [], ?int $relatedId = null): string
    {
        $explicit = $data['target_url'] ?? null;
        if (is_string($explicit) && $this->isSafeRelativePath($explicit)) {
            return $explicit;
        }

        $adId = $data['ad_id'] ?? $relatedId;

        return match ($type) {
            'availability_check', 'ad_auto_hidden', 'ad_approved', 'ad_rejected' => '/dashboard?tab=ads',
            'new_contact' => '/dashboard?tab=crm',
            'new_review' => '/dashboard?tab=reviews',
            'weekly_digest' => '/dashboard',
            'verification_update' => '/dashboard?tab=verification',
            'subscription_expiring', 'payment_confirmed', 'payment_rejected' => '/dashboard?tab=plans',
            'b2b_invoice' => '/b2b',
            'room_application' => '/rooms',
            'contract_update', 'review_request' => '/contracts',
            'property_match_alert' => '/matching',
            'inquiry_reply' => $adId ? "/ads/{$adId}" : '/notifications',
            'report_update' => $adId ? "/ads/{$adId}" : '/dashboard',
            default => '/notifications',
        };
    }

    private function isSafeRelativePath(string $path): bool
    {
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        if (str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
            return false;
        }

        $parts = parse_url($path);

        return is_array($parts)
            && empty($parts['scheme'])
            && empty($parts['host']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadCredentials(): ?array
    {
        if ($this->credentialsLoaded) {
            return $this->credentialsCache;
        }

        $this->credentialsLoaded = true;
        $configuredPath = (string) config('services.fcm.credentials', '');
        if ($configuredPath === '') {
            return $this->credentialsCache = null;
        }

        $absolutePath = $this->resolveCredentialsPath($configuredPath);
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return $this->credentialsCache = null;
        }

        $raw = @file_get_contents($absolutePath);
        if ($raw === false) {
            return $this->credentialsCache = null;
        }

        $decoded = json_decode($raw, true);

        return $this->credentialsCache = is_array($decoded) ? $decoded : null;
    }

    private function resolveCredentialsPath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function resolveProjectId(array $credentials): string
    {
        $configured = trim((string) config('services.fcm.project_id', ''));

        return $configured !== '' ? $configured : trim((string) ($credentials['project_id'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function getAccessToken(array $credentials): ?string
    {
        $clientEmail = (string) ($credentials['client_email'] ?? '');
        $privateKey = (string) ($credentials['private_key'] ?? '');
        if ($clientEmail === '' || $privateKey === '') {
            return null;
        }

        $cacheKey = 'fcm_oauth_token:'.sha1($clientEmail);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $clientEmail,
            'scope' => self::OAUTH_SCOPE,
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $unsigned = "{$header}.{$claims}";
        $signature = '';
        $signed = openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $signed) {
            Log::error('Failed to sign Firebase OAuth JWT with OpenSSL');

            return null;
        }

        $jwt = $unsigned.'.'.$this->base64UrlEncode($signature);

        try {
            $response = Http::asForm()
                ->timeout(15)
                ->post(self::OAUTH_TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);
        } catch (ConnectionException $e) {
            Log::error('Firebase OAuth request failed', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::error('Failed to exchange Firebase OAuth access token', [
                'status' => $response->status(),
            ]);

            return null;
        }

        $token = (string) ($response->json('access_token') ?? '');
        if ($token === '') {
            return null;
        }

        $expiresIn = max(60, ((int) ($response->json('expires_in') ?? 3600)) - 300);
        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function extractFcmErrorCode(mixed $json): string
    {
        if (! is_array($json)) {
            return '';
        }

        $details = $json['error']['details'] ?? [];
        if (is_array($details)) {
            foreach ($details as $detail) {
                if (is_array($detail) && isset($detail['errorCode'])) {
                    return (string) $detail['errorCode'];
                }
            }
        }

        return (string) ($json['error']['status'] ?? '');
    }

    private function shouldPruneToken(int $httpStatus, string $errorCode, string $body): bool
    {
        // Only prune on explicit UNREGISTERED (never generic 404 NOT_FOUND which can mean wrong project_id)
        if ($errorCode === 'UNREGISTERED') {
            return true;
        }

        if ($httpStatus === 400 && $errorCode === 'INVALID_ARGUMENT' && str_contains(strtolower($body), 'registration token')) {
            return true;
        }

        return false;
    }
}
