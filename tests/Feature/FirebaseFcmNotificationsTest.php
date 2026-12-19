<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\Notification\SendFcmNotificationJob;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserNotification;
use App\Services\FcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class FirebaseFcmNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function generateTempServiceAccount(): string
    {
        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $cnfCandidates = [
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY).'/openssl.cnf',
            'C:/xampp/php/extras/ssl/openssl.cnf',
        ];
        foreach ($cnfCandidates as $candidate) {
            if (is_file($candidate)) {
                $config['config'] = $candidate;
                break;
            }
        }

        $keyResource = openssl_pkey_new($config);
        $this->assertNotFalse($keyResource);

        $privateKeyPem = '';
        openssl_pkey_export($keyResource, $privateKeyPem, null, $config);

        $tempCredentials = tempnam(sys_get_temp_dir(), 'ejarku_fcm_test_');
        $this->assertIsString($tempCredentials);

        file_put_contents($tempCredentials, (string) json_encode([
            'type' => 'service_account',
            'project_id' => 'ejarku-test',
            'client_email' => 'firebase-adminsdk@ejarku-test.iam.gserviceaccount.com',
            'private_key' => $privateKeyPem,
        ]));

        return $tempCredentials;
    }

    public function test_device_token_registration_reassignment_validation_and_isolation(): void
    {
        $owner = User::factory()->create(['phone' => '01011112222']);
        $other = User::factory()->create(['phone' => '01033334444']);
        $token = str_repeat('a1b2c3d4', 8);

        $this->postJson('/api/notifications/device-token', [
            'token' => $token,
        ])->assertStatus(401);

        Sanctum::actingAs($owner);

        $this->postJson('/api/notifications/device-token', [
            'token' => 'short',
            'platform' => 'invalid',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['token', 'platform'])
            ->assertJsonPath('errors.token.0', 'رمز الجهاز قصير جداً وغير صالح.');

        $this->postJson('/api/notifications/device-token', [
            'token' => $token,
            'platform' => 'web',
            'device_label' => 'Android Chrome',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.platform', 'web');

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $owner->id,
            'token' => $token,
            'platform' => 'web',
        ]);

        // Another user cannot delete owner's token
        Sanctum::actingAs($other);
        $this->deleteJson('/api/notifications/device-token', [
            'token' => $token,
        ])->assertOk()
            ->assertJsonPath('data.removed', false);

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $owner->id,
            'token' => $token,
        ]);

        // Re-registering the same token moves ownership to the active user
        $this->postJson('/api/notifications/device-token', [
            'token' => $token,
            'platform' => 'android',
        ])->assertStatus(201);

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $other->id,
            'token' => $token,
            'platform' => 'android',
        ]);

        // Active owner can delete their own token
        $this->deleteJson('/api/notifications/device-token', [
            'token' => $token,
        ])->assertOk()
            ->assertJsonPath('data.removed', true);

        $this->assertDatabaseMissing('user_device_tokens', ['token' => $token]);
    }

    public function test_notification_observer_dispatches_only_when_configured_and_user_has_tokens(): void
    {
        Queue::fake();
        $tempCredentials = $this->generateTempServiceAccount();

        try {
            config([
                'services.fcm.enabled' => true,
                'services.fcm.credentials' => $tempCredentials,
                'services.fcm.project_id' => 'ejarku-test',
            ]);

            $noTokenUser = User::factory()->create(['phone' => '01055556666']);
            UserNotification::send([
                'user_id' => $noTokenUser->id,
                'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
                'title' => 'بدون جهاز',
                'body' => 'لا يجب إضافة مهمة في الـ queue',
            ]);
            Queue::assertNothingPushed();

            $withTokenUser = User::factory()->create(['phone' => '01055557777']);
            UserDeviceToken::create([
                'user_id' => $withTokenUser->id,
                'token' => str_repeat('device_tok_', 4),
                'platform' => 'web',
                'last_used_at' => now(),
            ]);

            // Both UserNotification::send() and Notification::create() dispatch through NotificationObserver
            UserNotification::send([
                'user_id' => $withTokenUser->id,
                'type' => UserNotification::TYPE_PROPERTY_MATCH_ALERT,
                'title' => 'عقار مطابق لطلبك بنسبة 92%',
                'body' => 'شقة في سموحة بسعر 12000 ج.م',
                'related_id' => 42,
            ]);

            Notification::create([
                'user_id' => $withTokenUser->id,
                'type' => 'new_contact',
                'title' => 'استفسار جديد',
                'body' => 'رسالة من عميل',
                'related_id' => 55,
            ]);

            Queue::assertPushed(SendFcmNotificationJob::class, 2);
        } finally {
            @unlink($tempCredentials);
        }
    }

    public function test_fcm_service_sends_http_v1_prunes_only_unregistered_and_guards_redirects(): void
    {
        $tempCredentials = $this->generateTempServiceAccount();

        try {
            config([
                'services.fcm.enabled' => true,
                'services.fcm.credentials' => $tempCredentials,
                'services.fcm.project_id' => 'ejarku-test',
            ]);

            $user = User::factory()->create(['phone' => '01077778888']);
            $validToken = str_repeat('valid_token_', 5);
            $staleToken = str_repeat('stale_token_', 5);
            $generic404Token = str_repeat('keep_token__', 5);

            UserDeviceToken::create(['user_id' => $user->id, 'token' => $validToken, 'platform' => 'web', 'last_used_at' => now()]);
            UserDeviceToken::create(['user_id' => $user->id, 'token' => $staleToken, 'platform' => 'web', 'last_used_at' => now()->subMinute()]);
            UserDeviceToken::create(['user_id' => $user->id, 'token' => $generic404Token, 'platform' => 'web', 'last_used_at' => now()->subMinutes(2)]);

            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response([
                    'access_token' => 'fake-oauth-access-token',
                    'expires_in' => 3600,
                ], 200),
                'https://fcm.googleapis.com/v1/projects/ejarku-test/messages:send' => static function (Request $request) use ($staleToken, $generic404Token) {
                    $tok = $request->data()['message']['token'] ?? '';
                    if ($tok === $staleToken) {
                        return Http::response([
                            'error' => [
                                'status' => 'NOT_FOUND',
                                'details' => [['errorCode' => 'UNREGISTERED']],
                            ],
                        ], 404);
                    }
                    if ($tok === $generic404Token) {
                        return Http::response(['error' => ['status' => 'NOT_FOUND']], 404);
                    }

                    return Http::response(['name' => 'projects/ejarku-test/messages/123'], 200);
                },
            ]);

            $service = app(FcmService::class);
            $this->assertSame('/notifications', $service->resolveTargetPath('custom', ['target_url' => '/\\evil.com']));
            $this->assertSame('/notifications', $service->resolveTargetPath('custom', ['target_url' => '//evil.com']));

            $sent = $service->sendToUser(
                userId: $user->id,
                title: 'عقار مطابق لطلبك',
                body: 'شقة 3 غرف في المعادي',
                type: UserNotification::TYPE_PROPERTY_MATCH_ALERT,
                data: ['target_url' => '/ads/99'],
                relatedId: 99,
            );

            $this->assertSame(1, $sent);
            $this->assertDatabaseHas('user_device_tokens', ['token' => $validToken]);
            $this->assertDatabaseHas('user_device_tokens', ['token' => $generic404Token]);
            $this->assertDatabaseMissing('user_device_tokens', ['token' => $staleToken]);
        } finally {
            @unlink($tempCredentials);
        }
    }

    public function test_fcm_service_throws_on_transient_errors_for_job_retries(): void
    {
        $tempCredentials = $this->generateTempServiceAccount();

        try {
            config([
                'services.fcm.enabled' => true,
                'services.fcm.credentials' => $tempCredentials,
                'services.fcm.project_id' => 'ejarku-test',
            ]);

            $user = User::factory()->create(['phone' => '01088889999']);
            UserDeviceToken::create([
                'user_id' => $user->id,
                'token' => str_repeat('retry_tok_', 5),
                'platform' => 'web',
                'last_used_at' => now(),
            ]);

            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
                'https://fcm.googleapis.com/v1/projects/ejarku-test/messages:send' => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
            ]);

            $this->expectException(RuntimeException::class);
            app(FcmService::class)->sendToUser($user->id, 'Title', 'Body', 'new_contact');
        } finally {
            @unlink($tempCredentials);
        }
    }

    public function test_fcm_service_skips_safely_when_credentials_file_is_missing(): void
    {
        config([
            'services.fcm.enabled' => true,
            'services.fcm.credentials' => sys_get_temp_dir().'/does-not-exist-ejarku-fcm.json',
        ]);

        Http::fake();
        $user = User::factory()->create(['phone' => '01099991111']);

        $service = app(FcmService::class);
        $this->assertFalse($service->isConfigured());
        $this->assertSame(0, $service->sendToUser($user->id, 'Title', 'Body', 'new_contact'));
        Http::assertNothingSent();
    }
}
