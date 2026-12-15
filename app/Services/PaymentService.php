<?php

namespace App\Services;

use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use App\Interfaces\PaymentRepositoryInterface;
use App\Interfaces\PlanRepositoryInterface;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Ad;
use App\Models\Banner;
use App\Models\FeaturedPartner;
use App\Models\FeaturedPurchase;
use App\Models\MarketingPackageOrder;
use App\Models\ServicePrice;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\CacheVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(
        private PaymentRepositoryInterface $paymentRepository,
        private PlanRepositoryInterface $planRepository,
    ) {}

    // GET /api/plans
    public function getPlans(?string $targetAudience = null): object
    {
        $plans = $this->planRepository->getAllActive();

        if ($targetAudience !== null && $targetAudience !== '') {
            return $plans->filter(
                static fn (object $plan): bool => ($plan->target_audience ?? 'all') === $targetAudience
                    || ($plan->target_audience ?? 'all') === 'all'
            )->values();
        }

        return $plans;
    }

    // POST /api/subscribe
    public function subscribe(array $data, int $userId): array
    {
        $user = User::find($userId);
        $vendor = $user->vendorProfile;

        if (! $vendor) {
            throw new \Exception('ليس لديك ملف معلن', 403);
        }

        $plan = $this->planRepository->findById($data['plan_id']);
        if (! $plan) {
            throw new \Exception('الباقة غير موجودة', 404);
        }

        $hasPending = Transaction::query()
            ->where('vendor_profile_id', $vendor->id)
            ->where('plan_id', $plan->id)
            ->where('type', 'subscription')
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            throw new \Exception('لديك طلب اشتراك قيد المراجعة بالفعل لهذه الباقة، يرجى انتظار تأكيد الإدارة.', 422);
        }

        $method = $data['method'];
        $this->ensureGatewayConfigured($method);
        $proofPath = isset($data['proof_image']) && $data['proof_image'] instanceof UploadedFile
            ? $data['proof_image']->store('payment_proofs', 'public')
            : null;

        // إنشاء transaction بـ pending
        $transaction = $this->paymentRepository->createTransaction([
            'vendor_profile_id' => $vendor->id,
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'type' => 'subscription',
            'method' => $method,
            'status' => 'pending',
            'reference' => isset($data['reference']) ? trim((string) $data['reference']) : null,
            'proof_image' => $proofPath,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
        ]);

        CacheVersion::bump('dashboard');

        try {
            NotificationService::notifyNewPayment(
                (string) ($vendor->display_name ?: $user->name ?: 'معلن'),
                (float) $plan->price,
                (string) $method,
                (int) $transaction->id
            );
        } catch (\Throwable) {
            // Ignore admin bell notification failure
        }

        return match ($method) {
            'paymob' => $this->handlePaymob($transaction, $plan, $user),
            'fawry' => $this->handleFawry($transaction, $plan, $user),
            default => $this->handleManual($transaction, $plan),
        };
    }

    // ── أسعار الخدمات الفردية ─────────────────────────────────
    public function getServicePricing(): array
    {
        $prices = ServicePrice::where('is_active', true)
            ->orderBy('service_type')
            ->orderBy('duration_days')
            ->get();

        $labels = [
            'feature_ad' => 'تمييز إعلان',
            'feature_company' => 'تمييز شركة',
            'add_banner' => 'إضافة بانر',
            'vacant_marketing' => 'باقة تسويق وتأجير الوحدة الفاضية',
        ];

        $grouped = [];
        foreach ($prices as $p) {
            $grouped[$p->service_type][] = [
                'id' => $p->id,
                'duration_days' => $p->duration_days,
                'price' => $p->price,
            ];
        }

        $result = [];
        foreach ($grouped as $type => $options) {
            $result[] = [
                'service_type' => $type,
                'label' => $labels[$type] ?? $type,
                'options' => $options,
            ];
        }

        return $result;
    }

    // ── شراء خدمة فردية ───────────────────────────────────────
    public function purchaseService(array $data, int $userId): array
    {
        $user = User::find($userId);
        $vendor = $user->vendorProfile;

        if (! $vendor) {
            throw new \Exception('ليس لديك ملف معلن', 403);
        }

        $servicePrice = ServicePrice::where('id', $data['service_price_id'])
            ->where('is_active', true)
            ->first();

        if (! $servicePrice) {
            throw new \Exception('خطة السعر غير متاحة', 404);
        }

        // تحقق من نوع الخدمة
        if ($servicePrice->service_type !== $data['service_type']) {
            throw new \Exception('نوع الخدمة لا يتطابق مع خطة السعر', 422);
        }

        $method = $data['method'];
        $this->ensureGatewayConfigured($method);
        $extraData = [];

        // ── تجهيز البيانات حسب نوع الخدمة ──
        if ($data['service_type'] === 'feature_ad') {
            $ad = Ad::where('id', $data['ad_id'])->where('user_id', $userId)->first();
            if (! $ad) {
                throw new \Exception('الإعلان غير موجود أو ليس ملكك', 404);
            }
            if ($ad->is_featured) {
                throw new \Exception('الإعلان مميز بالفعل', 422);
            }
            $extraData['ad_id'] = $ad->id;
        }

        if ($data['service_type'] === 'add_banner') {
            // رفع الصورة وحفظ البانر كغير مفعل (قيد المراجعة)
            $imagePath = $data['image']->store('banners', 'public');
            $banner = Banner::create([
                'marketplace_id' => $data['marketplace_id'] ?? null,
                'vendor_profile_id' => $vendor->id,
                'city_id' => $data['city_id'] ?? null,
                'image' => $imagePath,
                'link' => $data['link'] ?? null,
                'position' => $data['position'],
                'price' => $servicePrice->price,
                'starts_at' => now(),
                'expires_at' => $servicePrice->duration_days > 0
                    ? now()->addDays($servicePrice->duration_days)
                    : null,
                'is_active' => false, // قيد المراجعة
            ]);
            $extraData['banner_id'] = $banner->id;
        }

        if ($data['service_type'] === 'feature_company') {
            $extraData['featured_partner_id'] = null; // سيُنشأ بعد الدفع
        }

        $transactionType = match ($data['service_type']) {
            'feature_ad' => 'featured',
            'feature_company' => 'featured_partner',
            'add_banner' => 'banner',
        };

        $proofPath = isset($data['proof_image']) && $data['proof_image'] instanceof UploadedFile
            ? $data['proof_image']->store('payment_proofs', 'public')
            : null;

        // إنشاء الـ Transaction
        $transaction = $this->paymentRepository->createTransaction([
            'user_id' => $userId,
            'vendor_profile_id' => $vendor->id,
            'ad_id' => $extraData['ad_id'] ?? null,
            'banner_id' => $extraData['banner_id'] ?? null,
            'featured_partner_id' => $extraData['featured_partner_id'] ?? null,
            'amount' => $servicePrice->price,
            'type' => $transactionType,
            'method' => $method,
            'status' => 'pending',
            'proof_image' => $proofPath,
            'notes' => json_encode(['duration_days' => $servicePrice->duration_days]),
        ]);

        try {
            NotificationService::notifyNewPayment(
                (string) ($vendor->display_name ?: $user->name ?: 'معلن'),
                (float) $servicePrice->price,
                (string) $method,
                (int) $transaction->id
            );
        } catch (\Throwable) {
            // Ignore admin bell notification failure
        }

        // ← نمرر الـ $servicePrice بدل الـ $plan عشان الـ name والـ price
        $fakePlan = (object) [
            'id' => $servicePrice->id,
            'name' => match ($data['service_type']) {
                'feature_ad' => 'تمييز إعلان',
                'feature_company' => 'تمييز شركة',
                'add_banner' => 'إضافة بانر',
            },
            'price' => $servicePrice->price,
        ];

        return match ($method) {
            'paymob' => $this->handlePaymob($transaction, $fakePlan, $user),
            'fawry' => $this->handleFawry($transaction, $fakePlan, $user),
            default => $this->handleManual($transaction, $fakePlan),
        };
    }

    public function ensureGatewayConfigured(string $method): void
    {
        if ($method === 'paymob' && ! $this->isPaymobConfigured()) {
            throw new \Exception('الدفع بالبطاقة البنكية غير متاح حالياً، يرجى استخدام فودافون كاش أو إنستا باي.', 422);
        }
        if ($method === 'fawry' && ! $this->isFawryConfigured()) {
            throw new \Exception('الدفع عبر فوري غير متاح حالياً، يرجى استخدام فودافون كاش أو إنستا باي.', 422);
        }
    }

    public function isPaymobConfigured(): bool
    {
        return (bool) Setting::get('paymob_enabled', true)
            && filled(config('services.paymob.api_key'))
            && filled(config('services.paymob.integration_id'))
            && filled(config('services.paymob.iframe_id'));
    }

    public function isFawryConfigured(): bool
    {
        return (bool) Setting::get('fawry_enabled', true)
            && filled(config('services.fawry.merchant_code'))
            && filled(config('services.fawry.secure_key'))
            && filled(config('services.fawry.base_url'));
    }

    // ── Paymob ───────────────────────────────────────────────
    private function handlePaymob(object $transaction, object $plan, User $user): array
    {
        if (! $this->isPaymobConfigured()) {
            $this->paymentRepository->updateTransaction($transaction->id, ['status' => 'failed']);
            throw new \Exception('الدفع بالبطاقة البنكية غير متاح حالياً، يرجى استخدام فودافون كاش أو إنستا باي.', 422);
        }

        try {
            // Step 1: Auth token
            $authResponse = Http::post('https://accept.paymob.com/api/auth/tokens', [
                'api_key' => config('services.paymob.api_key'),
            ]);
            $authToken = $authResponse->json('token');

            // Step 2: Order registration
            $orderResponse = Http::post('https://accept.paymob.com/api/ecommerce/orders', [
                'auth_token' => $authToken,
                'delivery_needed' => false,
                'amount_cents' => $plan->price * 100,
                'currency' => 'EGP',
                'merchant_order_id' => $transaction->id,
                'items' => [[
                    'name' => $plan->name,
                    'amount_cents' => $plan->price * 100,
                    'description' => "باقة {$plan->name}",
                    'quantity' => 1,
                ]],
            ]);
            $orderId = $orderResponse->json('id');

            // Step 3: Payment key
            $paymentKeyResponse = Http::post('https://accept.paymob.com/api/acceptance/payment_keys', [
                'auth_token' => $authToken,
                'amount_cents' => $plan->price * 100,
                'expiration' => 3600,
                'order_id' => $orderId,
                'billing_data' => [
                    'apartment' => 'NA',
                    'email' => $user->email ?? 'NA',
                    'floor' => 'NA',
                    'first_name' => $user->name,
                    'street' => 'NA',
                    'building' => 'NA',
                    'phone_number' => $user->phone,
                    'shipping_method' => 'NA',
                    'postal_code' => 'NA',
                    'city' => 'NA',
                    'country' => 'EG',
                    'last_name' => 'NA',
                    'state' => 'NA',
                ],
                'currency' => 'EGP',
                'integration_id' => config('services.paymob.integration_id'),
            ]);
            $paymentKey = $paymentKeyResponse->json('token');

            // تحديث الـ transaction بـ reference
            $this->paymentRepository->updateTransaction($transaction->id, [
                'reference' => (string) $orderId,
            ]);

            return [
                'method' => 'paymob',
                'payment_url' => 'https://accept.paymob.com/api/acceptance/iframes/'.config('services.paymob.iframe_id')."?payment_token={$paymentKey}",
                'transaction_id' => $transaction->id,
            ];
        } catch (\Exception $e) {
            Log::error('Paymob error: '.$e->getMessage());
            $this->paymentRepository->updateTransaction($transaction->id, ['status' => 'failed']);
            throw new \Exception('حدث خطأ في بوابة الدفع', 500);
        }
    }

    // ── Fawry ────────────────────────────────────────────────
    private function handleFawry(object $transaction, object $plan, User $user): array
    {
        if (! $this->isFawryConfigured()) {
            $this->paymentRepository->updateTransaction($transaction->id, ['status' => 'failed']);
            throw new \Exception('الدفع عبر فوري غير متاح حالياً، يرجى استخدام فودافون كاش أو إنستا باي.', 422);
        }

        try {
            $merchantCode = config('services.fawry.merchant_code');
            $secureKey = config('services.fawry.secure_key');
            $refNumber = 'EJK-'.$transaction->id.'-'.time();

            // توليد الـ signature
            $signature = hash(
                'sha256',
                $merchantCode.
                    $refNumber.
                    $user->phone.
                    $transaction->id.
                    number_format($plan->price, 2, '.', '').
                    $secureKey
            );

            $response = Http::post(config('services.fawry.base_url').'/ECommerceWeb/Fawry/payments/charge', [
                'merchantCode' => $merchantCode,
                'merchantRefNum' => $refNumber,
                'customerMobile' => $user->phone,
                'customerEmail' => $user->email ?? '',
                'paymentMethod' => 'PAYATFAWRY',
                'amount' => $plan->price,
                'currencyCode' => 'EGP',
                'description' => "باقة {$plan->name} - إيجاركو",
                'chargeItems' => [[
                    'itemId' => (string) $plan->id,
                    'description' => $plan->name,
                    'price' => $plan->price,
                    'quantity' => 1,
                ]],
                'signature' => $signature,
            ]);

            $fawryRefNum = $response->json('referenceNumber');

            $this->paymentRepository->updateTransaction($transaction->id, [
                'reference' => $fawryRefNum ?? $refNumber,
            ]);

            return [
                'method' => 'fawry',
                'reference_number' => $fawryRefNum ?? $refNumber,
                'amount' => $plan->price,
                'expires_in' => '24 ساعة',
                'transaction_id' => $transaction->id,
                'message' => 'ادفع في أي فرع فوري برقم المرجع',
            ];
        } catch (\Exception $e) {
            Log::error('Fawry error: '.$e->getMessage());
            $this->paymentRepository->updateTransaction($transaction->id, ['status' => 'failed']);
            throw new \Exception('حدث خطأ في بوابة فوري', 500);
        }
    }

    // ── يدوي (فودافون كاش / إنستاباي / كاش) ─────────────────
    private function handleManual(object $transaction, object $plan): array
    {
        $hasProof = ! empty($transaction->proof_image);
        $message = $hasProof
            ? 'تم استلام طلبك وإيصال التحويل بنجاح، وسيتم تفعيل الخدمة فور مراجعة الإدارة.'
            : 'تم إنشاء طلب الدفع بنجاح. يرجى التحويل عبر القنوات الموضحة ليتم تأكيد الطلب وتفعيله من الإدارة.';

        $paymentDetails = match ($transaction->method) {
            'vodafone_cash' => [
                'vodafone_cash' => (string) Setting::get('vodafone_number', config('services.payment.vodafone_number') ?: ''),
            ],
            'instapay' => [
                'instapay' => (string) Setting::get('instapay_number', config('services.payment.instapay_number') ?: ''),
            ],
            default => [],
        };

        return [
            'method' => $transaction->method,
            'transaction_id' => $transaction->id,
            'reference' => $transaction->reference,
            'amount' => $plan->price,
            'message' => $message,
            'payment_details' => $paymentDetails,
        ];
    }

    // ── Paymob Callback (POST /api/payment/paymob/callback) ──
    public function paymobCallback(array $data): void
    {
        // التحقق من الـ HMAC
        $hmac = $data['hmac'] ?? '';
        $secretKey = config('services.paymob.hmac_secret');

        $fields = [
            'amount_cents',
            'created_at',
            'currency',
            'error_occured',
            'has_parent_transaction',
            'id',
            'integration_id',
            'is_3d_secure',
            'is_auth',
            'is_capture',
            'is_refunded',
            'is_standalone_payment',
            'is_voided',
            'order.id',
            'owner',
            'pending',
            'source_data.pan',
            'source_data.sub_type',
            'source_data.type',
            'success',
        ];

        $concatenated = '';
        foreach ($fields as $field) {
            $keys = explode('.', $field);
            $value = $data;
            foreach ($keys as $key) {
                $value = $value[$key] ?? '';
            }
            $concatenated .= $value;
        }

        $calculatedHmac = hash('sha512', $concatenated.$secretKey);

        if ($calculatedHmac !== $hmac) {
            Log::warning('Paymob invalid HMAC');

            return;
        }

        if ($data['success'] !== 'true') {
            return;
        }

        $orderId = $data['order']['id'] ?? null;
        if (! $orderId) {
            return;
        }

        DB::transaction(function () use ($orderId): void {
            $transaction = Transaction::query()
                ->where('reference', (string) $orderId)
                ->lockForUpdate()
                ->first();

            if (! $transaction || $transaction->status !== 'pending') {
                return;
            }

            $this->activateTransaction($transaction);
        });
    }

    // ── Fawry Callback (POST /api/payment/fawry/callback) ────
    public function fawryCallback(array $data): void
    {
        $reference = $data['merchantRefNumber'] ?? '';
        $status = $data['paymentStatus'] ?? '';

        if ($status !== 'PAID' || $reference === '') {
            return;
        }

        DB::transaction(function () use ($reference): void {
            $transaction = Transaction::query()
                ->where('reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $transaction || $transaction->status !== 'pending') {
                return;
            }

            $this->activateTransaction($transaction);
        });
    }

    public function initiatePolymorphicCheckout(object $transaction, string $itemName, User $user): array
    {
        $payableItem = (object) [
            'id' => $transaction->payable_id ?? $transaction->id,
            'name' => $itemName,
            'price' => (float) $transaction->amount,
        ];

        return match ($transaction->method) {
            'paymob' => $this->handlePaymob($transaction, $payableItem, $user),
            'fawry' => $this->handleFawry($transaction, $payableItem, $user),
            default => $this->handleManual($transaction, $payableItem),
        };
    }

    // ── تأكيد يدوي من الأدمن ─────────────────────────────────
    public function confirmManual(int $transactionId): void
    {
        DB::transaction(function () use ($transactionId): void {
            $transaction = Transaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->first();

            if (! $transaction || $transaction->status !== 'pending') {
                throw new \Exception('العملية غير موجودة أو تمت معالجتها مسبقاً');
            }

            $this->activateTransaction($transaction);
        });
    }

    // ── تفعيل العملية — مشترك بين كل وسائل الدفع ─────────────
    private function activateTransaction(object $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            // تحديث الـ transaction
            $this->paymentRepository->updateTransaction($transaction->id, [
                'status' => 'completed',
                'updated_at' => now(),
            ]);

            $vendor = $transaction->vendor_profile_id
                ? DB::table('vendor_profiles')
                    ->where('id', $transaction->vendor_profile_id)
                    ->select(['user_id', 'display_name', 'marketplace_id'])
                    ->first()
                : null;

            $targetUserId = $transaction->user_id ?? $vendor?->user_id;

            // ── التوزيع حسب نوع العملية ──
            match ($transaction->type) {
                'subscription' => $this->handleSubscriptionActivation($transaction),
                'featured' => $this->handleFeatureAdActivation($transaction),
                'featured_partner' => $this->handleFeatureCompanyActivation($transaction, $vendor),
                'banner' => $this->handleBannerActivation($transaction, $vendor),
                'vacant_marketing' => $this->handleVacantMarketingActivation($transaction),
                'room_contract_payment' => $this->handleRoomContractPaymentActivation($transaction),
                'b2b_invoice' => $this->handleB2bInvoiceActivation($transaction),
                default => null,
            };

            // إشعار المعلن
            if ($targetUserId) {
                $title = match ($transaction->type) {
                    'subscription' => 'تم تفعيل باقتك بنجاح',
                    'featured' => 'تم تمييز إعلانك بنجاح',
                    'featured_partner' => 'تم تمييز شركتك بنجاح',
                    'banner' => 'تم استلام طلب البانر',
                    'vacant_marketing' => 'تم تفعيل باقة تسويق الوحدة',
                    default => 'تم معالجة الدفع بنجاح',
                };

                $body = match ($transaction->type) {
                    'subscription' => 'تم تفعيل باقتك بنجاح',
                    'featured' => 'إعلانك أصبح مميزاً الآن',
                    'featured_partner' => 'شركتك مميزة الآن وستظهر للمستخدمين',
                    'banner' => 'تم استلام بانرك وهو قيد المراجعة من الإدارة',
                    'vacant_marketing' => 'تم تأكيد الدفع وتفعيل باقة تسويق وحدتك وتمييز الإعلان',
                    default => 'تم معالجة الدفع بنجاح',
                };

                UserNotification::create([
                    'user_id' => $targetUserId,
                    'type' => 'payment_confirmed',
                    'title' => $title,
                    'body' => $body,
                    'data' => json_encode(['transaction_id' => $transaction->id, 'type' => $transaction->type]),
                ]);
            }

            DB::afterCommit(static function () use ($targetUserId): void {
                // clear caches across dashboard, storefront, and admin stats
                if ($targetUserId) {
                    Cache::forget("dashboard_stats_{$targetUserId}");
                    Cache::forget("vendor_profile_{$targetUserId}");
                }
                Cache::forget('admin_stats');
                CacheVersion::bump('ads', 'dashboard', 'home', 'search', 'vendors', 'admin_notifications');
            });
        });
    }

    // ── تفعيل الباقة ─────────────────────────────────────────
    private function handleSubscriptionActivation(object $transaction): void
    {
        $plan = $this->planRepository->findById($transaction->plan_id);

        $this->paymentRepository->cancelActiveSubscriptions($transaction->vendor_profile_id);

        $this->paymentRepository->createSubscription([
            'vendor_profile_id' => $transaction->vendor_profile_id,
            'plan_id' => $transaction->plan_id,
            'starts_at' => now(),
            'expires_at' => now()->addDays($plan->duration_days),
            'status' => 'active',
        ]);
    }

    // ── تمييز إعلان ──────────────────────────────────────────
    private function handleFeatureAdActivation(object $transaction): void
    {
        $notes = json_decode($transaction->notes, true);
        $durationDays = $notes['duration_days'] ?? 7;

        $ad = Ad::find($transaction->ad_id);
        if ($ad) {
            $durationInt = (int) $durationDays;
            $ad->update([
                'is_featured' => true,
                'featured_until' => $durationInt > 0 ? now()->addDays($durationInt) : null,
            ]);

            FeaturedPurchase::create([
                'ad_id' => $ad->id,
                'vendor_profile_id' => $transaction->vendor_profile_id,
                'price' => $transaction->amount,
                'duration' => ($durationInt === 0 || $durationInt >= 28) ? 'monthly' : 'weekly',
                'starts_at' => now(),
                'expires_at' => $durationInt > 0 ? now()->addDays($durationInt) : null,
            ]);
        }
    }

    // ── تمييز شركة ───────────────────────────────────────────
    private function handleFeatureCompanyActivation(object $transaction, ?object $vendor): void
    {
        $notes = json_decode($transaction->notes, true);
        $durationDays = $notes['duration_days'] ?? 7;

        $fp = FeaturedPartner::updateOrCreate(
            ['vendor_profile_id' => $transaction->vendor_profile_id],
            [
                'marketplace_id' => $vendor->marketplace_id ?? null,
                'name' => $vendor->display_name ?: 'شركة',
                'logo' => 'default_partner.png',
                'website' => null,
                'price' => $transaction->amount,
                'is_active' => true,
                'starts_at' => now(),
                'expires_at' => $durationDays > 0 ? now()->addDays($durationDays) : null,
            ]
        );

        // ربط الـ transaction بالـ featured_partner
        $this->paymentRepository->updateTransaction($transaction->id, [
            'featured_partner_id' => $fp->id,
        ]);
    }

    // ── تفعيل البانر (قيد المراجعة) ──────────────────────────
    private function handleBannerActivation(object $transaction, ?object $vendor): void
    {
        // البانر محفوظ بالفعل وغير مفعل — نبقيه كذلك لحد ما الأدمن يوافق
        // بس نحدث الـ notes إن الدفع تم
        $this->paymentRepository->updateTransaction($transaction->id, [
            'notes' => json_encode(array_merge(
                json_decode($transaction->notes, true) ?? [],
                ['payment_confirmed' => true, 'awaiting_review' => true]
            )),
        ]);
    }

    private function handleVacantMarketingActivation(object $transaction): void
    {
        $order = ! empty($transaction->payable_id)
            ? MarketingPackageOrder::find($transaction->payable_id)
            : MarketingPackageOrder::where('transaction_id', $transaction->id)->first();

        if (! $order) {
            return;
        }

        $packageCode = $order->package_code instanceof MarketingPackageCode
            ? $order->package_code
            : MarketingPackageCode::tryFrom((string) $order->package_code);

        $orderUpdates = [
            'status' => MarketingOrderStatus::Paid->value,
        ];

        if ($packageCode === MarketingPackageCode::RentIn7Days) {
            $orderUpdates['sla_starts_at'] = now();
            $orderUpdates['sla_deadline_at'] = now()->addDays(7);
        }

        $order->update($orderUpdates);

        $featuredDays = $packageCode === MarketingPackageCode::VacantBoostPro ? 14 : 7;
        $ad = Ad::find($order->ad_id);
        if ($ad) {
            $expiresAt = now()->addDays($featuredDays);

            $ad->update([
                'is_featured' => true,
                'featured_until' => $expiresAt,
            ]);

            $vendorProfileId = $transaction->vendor_profile_id
                ?? $order->vendor_profile_id
                ?? $ad->vendor_profile_id;

            if ($vendorProfileId) {
                FeaturedPurchase::create([
                    'ad_id' => $ad->id,
                    'vendor_profile_id' => $vendorProfileId,
                    'price' => $transaction->amount,
                    'duration' => $featuredDays >= 28 ? 'monthly' : 'weekly',
                    'starts_at' => now(),
                    'expires_at' => $expiresAt,
                ]);
            }
        }
    }

    private function handleRoomContractPaymentActivation(object $transaction): void
    {
        $paymentId = ! empty($transaction->payable_id)
            ? (int) $transaction->payable_id
            : (int) (json_decode((string) ($transaction->notes ?? ''), true)['contract_payment_id'] ?? 0);

        if ($paymentId <= 0) {
            return;
        }

        app(ContractService::class)->markPaymentPaid(
            paymentId: $paymentId,
            transactionId: (int) $transaction->id,
            paidAmount: (float) $transaction->amount,
        );
    }

    private function handleB2bInvoiceActivation(object $transaction): void
    {
        $invoiceId = ! empty($transaction->payable_id)
            ? (int) $transaction->payable_id
            : (int) (json_decode((string) ($transaction->notes ?? ''), true)['corporate_invoice_id'] ?? 0);

        if ($invoiceId <= 0) {
            return;
        }

        app(B2bHousingService::class)->markInvoicePaid(
            invoiceId: $invoiceId,
            transactionId: (int) $transaction->id,
            paidAmount: (float) $transaction->amount,
        );
    }
}
