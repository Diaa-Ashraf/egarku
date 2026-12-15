<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Enums\MarketingOrderStatus;
use App\Enums\MarketingPackageCode;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Ad;
use App\Models\MarketingPackageOrder;
use App\Models\ServicePrice;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class MarketingOrderService
{
    public function __construct(
        private FeatureFlagService $featureFlags,
        private PaymentServiceInterface $paymentService
    ) {}

    /**
     * @return array{packages: array<int, array<string, mixed>>, addons: array<int, array<string, mixed>>}
     */
    public function catalog(): array
    {
        $servicePrices = ServicePrice::query()
            ->where('service_type', 'vacant_marketing')
            ->where('is_active', true)
            ->orderBy('duration_days')
            ->get();

        $basicPrice = (float) ($servicePrices->firstWhere('duration_days', 7)?->price ?? 499.00);
        $proPrice = (float) ($servicePrices->firstWhere('duration_days', 14)?->price ?? 1199.00);

        $packages = [
            [
                'code' => MarketingPackageCode::VacantBoostBasic->value,
                'name' => MarketingPackageCode::VacantBoostBasic->label(),
                'pricing_model' => 'upfront',
                'upfront_amount' => $basicPrice,
                'success_fee_pct' => null,
                'featured_days' => 7,
                'included_items' => ['تمييز الإعلان لمدة 7 أيام', 'صياغة احترافية للإعلان', 'نشر في قنوات المنصة'],
            ],
            [
                'code' => MarketingPackageCode::VacantBoostPro->value,
                'name' => MarketingPackageCode::VacantBoostPro->label(),
                'pricing_model' => 'upfront',
                'upfront_amount' => $proPrice,
                'success_fee_pct' => null,
                'featured_days' => 14,
                'included_items' => ['تمييز الإعلان لمدة 14 يوماً', 'تصوير احترافي للوحدة', 'حملة مطابقة وإشعارات للمستأجرين المناسبين', 'نشر مخصص عبر السوشيال ميديا'],
            ],
        ];

        if ($this->featureFlags->isEnabled('rent_in_7_days')) {
            $successPct = (float) $this->featureFlags->config('rent_in_7_days', 'success_fee_pct_min', 50);
            $packages[] = [
                'code' => MarketingPackageCode::RentIn7Days->value,
                'name' => MarketingPackageCode::RentIn7Days->label(),
                'pricing_model' => 'success_fee',
                'upfront_amount' => 0.00,
                'success_fee_pct' => $successPct,
                'featured_days' => 7,
                'sla_days' => (int) $this->featureFlags->config('rent_in_7_days', 'sla_days', 7),
                'included_items' => ['ضمان إتمام التأجير خلال 7 أيام', 'فلترة المستأجرين وترتيب 2-3 معاينات جادة فقط', 'رسوم نجاح نسبة من أول شهر عند التعاقد'],
            ];
        }

        $addons = [];
        foreach ($this->addonsPriceMap() as $code => $meta) {
            $addons[] = [
                'code' => $code,
                'label' => $meta['label'],
                'price' => $meta['price'],
            ];
        }

        return [
            'packages' => $packages,
            'addons' => $addons,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{order: MarketingPackageOrder, payment: array<string, mixed>}
     */
    public function createOrder(array $data, int $userId): array
    {
        $user = User::with('vendorProfile')->findOrFail($userId);
        $ad = Ad::findOrFail((int) $data['ad_id']);

        if ($ad->user_id !== $userId) {
            throw new \Exception('غير مصرح بطلب باقة تسويق لهذا الإعلان', 403);
        }

        if ($ad->availability_status === AvailabilityStatus::Rented) {
            throw new \Exception('لا يمكن طلب باقة تسويق لوحدة مؤجرة بالفعل', 422);
        }

        $packageCode = MarketingPackageCode::from($data['package_code']);

        if ($packageCode === MarketingPackageCode::RentIn7Days && ! $this->featureFlags->isEnabled('rent_in_7_days')) {
            throw new \Exception('باقة شقتك بتتأجر في 7 أيام غير مفعّلة حالياً', 403);
        }

        $hasActiveOrder = MarketingPackageOrder::query()
            ->where('ad_id', $ad->id)
            ->whereIn('status', [
                MarketingOrderStatus::PendingPayment->value,
                MarketingOrderStatus::Paid->value,
                MarketingOrderStatus::Onboarding->value,
                MarketingOrderStatus::MarketingActive->value,
                MarketingOrderStatus::ViewingsInProgress->value,
            ])
            ->exists();

        if ($hasActiveOrder) {
            throw new \Exception('يوجد طلب باقة تسويق نشط بالفعل لهذه الوحدة', 422);
        }

        $catalog = $this->catalog();
        $packageMeta = collect($catalog['packages'])->firstWhere('code', $packageCode->value);

        $selectedAddons = array_values(array_unique($data['addons'] ?? []));
        $addonsMap = $this->addonsPriceMap();
        $addonsTotal = 0.0;

        foreach ($selectedAddons as $addonCode) {
            $addonsTotal += (float) ($addonsMap[$addonCode]['price'] ?? 0);
        }

        $this->paymentService->ensureGatewayConfigured((string) $data['method']);

        $baseAmount = (float) ($packageMeta['upfront_amount'] ?? 0);
        $totalAmount = round($baseAmount + $addonsTotal, 2);
        $proofPath = isset($data['proof_image']) && $data['proof_image'] instanceof UploadedFile
            ? $data['proof_image']->store('payment_proofs', 'public')
            : null;

        [$order, $transaction] = DB::transaction(static function () use ($ad, $user, $userId, $packageCode, $packageMeta, $selectedAddons, $totalAmount, $proofPath, $data): array {
            $order = MarketingPackageOrder::create([
                'ad_id' => $ad->id,
                'vendor_profile_id' => $user->vendorProfile?->id,
                'user_id' => $userId,
                'package_code' => $packageCode->value,
                'addons' => $selectedAddons,
                'pricing_model' => $packageMeta['pricing_model'] ?? 'upfront',
                'upfront_amount' => $totalAmount,
                'success_fee_pct' => $packageMeta['success_fee_pct'] ?? null,
                'status' => MarketingOrderStatus::PendingPayment->value,
                'notes' => $data['notes'] ?? null,
            ]);

            $transaction = Transaction::create([
                'user_id' => $userId,
                'vendor_profile_id' => $user->vendorProfile?->id,
                'ad_id' => $ad->id,
                'payable_type' => MarketingPackageOrder::class,
                'payable_id' => $order->id,
                'amount' => $totalAmount,
                'type' => 'vacant_marketing',
                'method' => $data['method'],
                'status' => 'pending',
                'proof_image' => $proofPath,
                'notes' => json_encode([
                    'order_number' => $order->order_number,
                    'package_code' => $packageCode->value,
                    'addons' => $selectedAddons,
                ]),
            ]);

            $order->update(['transaction_id' => $transaction->id]);

            return [$order, $transaction];
        });

        $payment = $this->paymentService->initiatePolymorphicCheckout(
            $transaction,
            $packageCode->label(),
            $user
        );

        try {
            NotificationService::notifyNewMarketingOrder($order->order_number, $ad->title, $totalAmount);
        } catch (\Throwable) {
            // Ignore admin bell notification failure
        }

        return [
            'order' => $order->fresh([
                'ad:id,title,share_slug',
                'transaction:id,amount,method,status,reference',
            ]),
            'payment' => $payment,
        ];
    }

    public function listForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return MarketingPackageOrder::query()
            ->where('user_id', $userId)
            ->select([
                'id',
                'order_number',
                'ad_id',
                'user_id',
                'package_code',
                'addons',
                'pricing_model',
                'upfront_amount',
                'success_fee_pct',
                'status',
                'sla_starts_at',
                'sla_deadline_at',
                'transaction_id',
                'created_at',
            ])
            ->with([
                'ad:id,title,share_slug,availability_status',
                'transaction:id,amount,method,status',
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function showForUser(int $orderId, int $userId): MarketingPackageOrder
    {
        $order = MarketingPackageOrder::with([
            'ad:id,title,share_slug,availability_status,is_featured,featured_until',
            'transaction:id,amount,method,status,reference',
            'assignedAdmin:id,name',
        ])->findOrFail($orderId);

        if ($order->user_id !== $userId) {
            throw new \Exception('غير مصرح بعرض طلب التسويق هذا', 403);
        }

        return $order;
    }

    public function updateStatus(
        MarketingPackageOrder $order,
        MarketingOrderStatus $newStatus,
        ?int $adminId = null,
        ?string $notes = null
    ): MarketingPackageOrder {
        DB::transaction(static function () use ($order, $newStatus, $adminId, $notes): void {
            $updates = ['status' => $newStatus->value];

            if ($adminId !== null) {
                $updates['assigned_admin_id'] = $adminId;
            }
            if ($notes !== null && $notes !== '') {
                $updates['notes'] = $notes;
            }

            $order->update($updates);

            $ad = $order->ad;
            if ($newStatus === MarketingOrderStatus::Leased && $ad) {
                $ad->update([
                    'availability_status' => AvailabilityStatus::Rented->value,
                    'availability_updated_at' => now(),
                ]);
            }

            UserNotification::send([
                'user_id' => $order->user_id,
                'type' => UserNotification::TYPE_CONTRACT_UPDATE,
                'title' => 'تحديث حالة باقة تسويق الوحدة',
                'body' => "تم تحديث حالة طلب التسويق رقم {$order->order_number} إلى: {$newStatus->label()}",
                'related_id' => $order->id,
                'related_type' => MarketingPackageOrder::class,
            ]);
        });

        return $order->fresh(['ad', 'transaction', 'assignedAdmin:id,name']);
    }

    /**
     * @return array<string, array{label: string, price: float}>
     */
    private function addonsPriceMap(): array
    {
        return [
            'photography' => ['label' => 'تصوير احترافي للوحدة', 'price' => 350.00],
            'copywriting' => ['label' => 'كتابة إعلان تسويقي احترافي', 'price' => 150.00],
            'social_push' => ['label' => 'ترويج في مجموعات ومنصات التواصل', 'price' => 250.00],
            'matching_blast' => ['label' => 'إرسال فوري لأكثر المستأجرين تطابقاً', 'price' => 200.00],
            'cleaning' => ['label' => 'تنظيف وتجهيز قبل المعاينات والتسليم', 'price' => 450.00],
            'contract_prep' => ['label' => 'تجهيز عقد إيجار موثّق', 'price' => 200.00],
            'tenant_screening' => ['label' => 'فحص وتقييم المستأجرين الجادين', 'price' => 250.00],
        ];
    }
}
