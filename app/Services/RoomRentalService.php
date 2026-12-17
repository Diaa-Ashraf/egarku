<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractPaymentStatus;
use App\Enums\ContractPaymentType;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Enums\GenderPreference;
use App\Enums\PropertyType;
use App\Enums\RoomApplicationStatus;
use App\Enums\RoomType;
use App\Interfaces\Services\PaymentServiceInterface;
use App\Models\Ad;
use App\Models\ContractPayment;
use App\Models\RentalContract;
use App\Models\RoomApplication;
use App\Models\RoomListing;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\CacheVersion;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class RoomRentalService
{
    public const DEFAULT_PLATFORM_FEE_PCT = 0.0;

    public function __construct(
        private readonly CreditScoreService $creditScoreService,
        private readonly PaymentServiceInterface $paymentService,
        private readonly FeatureFlagService $featureFlags,
    ) {}

    public function browseRooms(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = RoomListing::query()
            ->where('is_active', true)
            ->whereHas('ad', static function ($adQuery) use ($filters): void {
                $adQuery->where('status', 'active')
                    ->whereNull('deleted_at');

                if (! empty($filters['area_id'])) {
                    $adQuery->where('area_id', (int) $filters['area_id']);
                }

                if (! empty($filters['city_id'])) {
                    $adQuery->whereHas('area', static fn ($areaQ) => $areaQ->where('city_id', (int) $filters['city_id']));
                }
            })
            ->with([
                'ad:id,title,share_slug,area_id,availability_status,price',
                'ad.area:id,name,city_id',
                'ad.area.city:id,name',
                'ad.mainImage:id,ad_id,path',
                'host:id,name,avatar',
                'host.creditProfile:id,user_id,score,tier',
            ])
            ->select([
                'id',
                'ad_id',
                'host_user_id',
                'room_type',
                'bed_count',
                'bathroom_shared',
                'gender_preference',
                'smoking_allowed',
                'pets_allowed',
                'guests_allowed',
                'utilities_included',
                'monthly_rent',
                'deposit_amount',
                'min_stay_months',
                'max_occupants',
                'available_from',
                'created_at',
            ]);

        if (! empty($filters['room_type'])) {
            $query->where('room_type', (string) $filters['room_type']);
        }

        if (! empty($filters['gender_preference'])) {
            $query->where('gender_preference', (string) $filters['gender_preference']);
        }

        if (isset($filters['max_rent']) && is_numeric($filters['max_rent'])) {
            $query->where('monthly_rent', '<=', (float) $filters['max_rent']);
        }

        if (array_key_exists('smoking_allowed', $filters) && $filters['smoking_allowed'] !== null) {
            $query->where('smoking_allowed', (bool) $filters['smoking_allowed']);
        }

        if (array_key_exists('pets_allowed', $filters) && $filters['pets_allowed'] !== null) {
            $query->where('pets_allowed', (bool) $filters['pets_allowed']);
        }

        if (array_key_exists('utilities_included', $filters) && $filters['utilities_included'] !== null) {
            $query->where('utilities_included', (bool) $filters['utilities_included']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function showRoom(int $roomListingId): RoomListing
    {
        return RoomListing::query()
            ->where('is_active', true)
            ->with([
                'ad:id,title,share_slug,description,area_id,availability_status,price,user_id',
                'ad.area:id,name,city_id',
                'ad.area.city:id,name',
                'ad.images:id,ad_id,path,is_main',
                'host:id,name,avatar,created_at',
                'host.creditProfile:id,user_id,score,tier,average_rating,reviews_count',
            ])
            ->findOrFail($roomListingId);
    }

    public function publishRoom(int $hostUserId, array $data): RoomListing
    {
        $ad = Ad::query()->findOrFail((int) $data['ad_id']);

        if ((int) $ad->user_id !== $hostUserId) {
            throw new AccessDeniedHttpException('لا يمكنك نشر غرفة لإعلان لا تملكه.');
        }

        return DB::transaction(static function () use ($ad, $hostUserId, $data): RoomListing {
            if ($ad->property_type === null) {
                $ad->update(['property_type' => PropertyType::Room->value]);
            }

            return RoomListing::updateOrCreate(
                ['ad_id' => $ad->id],
                [
                    'host_user_id' => $hostUserId,
                    'room_type' => $data['room_type'],
                    'bed_count' => $data['bed_count'] ?? 1,
                    'bathroom_shared' => $data['bathroom_shared'] ?? true,
                    'gender_preference' => $data['gender_preference'] ?? GenderPreference::Any->value,
                    'smoking_allowed' => $data['smoking_allowed'] ?? false,
                    'pets_allowed' => $data['pets_allowed'] ?? false,
                    'guests_allowed' => $data['guests_allowed'] ?? true,
                    'quiet_hours_after' => $data['quiet_hours_after'] ?? null,
                    'utilities_included' => $data['utilities_included'] ?? true,
                    'included_utilities' => $data['included_utilities'] ?? null,
                    'monthly_rent' => $data['monthly_rent'],
                    'deposit_amount' => $data['deposit_amount'] ?? 0,
                    'min_stay_months' => $data['min_stay_months'] ?? 1,
                    'max_occupants' => $data['max_occupants'] ?? 1,
                    'available_from' => $data['available_from'] ?? null,
                    'house_rules' => $data['house_rules'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                ]
            );
        });
    }

    public function calculateCompatibilityScore(RoomListing $listing, array $applicantData): int
    {
        $score = 100;

        if (! $listing->smoking_allowed && ! empty($applicantData['smoker'])) {
            $score -= 30;
        }

        if (! $listing->pets_allowed && ! empty($applicantData['has_pets'])) {
            $score -= 25;
        }

        $pref = $listing->gender_preference instanceof GenderPreference
            ? $listing->gender_preference->value
            : (string) $listing->gender_preference;
        $gender = $applicantData['gender'] ?? null;

        if ($pref === GenderPreference::MaleOnly->value && $gender === 'female') {
            $score -= 45;
        } elseif ($pref === GenderPreference::FemaleOnly->value && $gender === 'male') {
            $score -= 45;
        }

        $stayMonths = (int) ($applicantData['stay_months'] ?? 1);
        if ($stayMonths < (int) $listing->min_stay_months) {
            $score -= 20;
        }

        return max(0, min(100, $score));
    }

    public function apply(int $applicantId, int $roomListingId, array $data): RoomApplication
    {
        $listing = RoomListing::query()->where('is_active', true)->findOrFail($roomListingId);

        if ((int) $listing->host_user_id === $applicantId) {
            throw new UnprocessableEntityHttpException('لا يمكنك التقديم على غرفة تقوم باستضافتها بنفسك.');
        }

        $existing = RoomApplication::query()
            ->where('room_listing_id', $listing->id)
            ->where('applicant_id', $applicantId)
            ->whereIn('status', [
                RoomApplicationStatus::Pending->value,
                RoomApplicationStatus::Accepted->value,
                RoomApplicationStatus::Contracted->value,
            ])
            ->exists();

        if ($existing) {
            throw new UnprocessableEntityHttpException('لديك طلب نشط بالفعل على هذه الغرفة.');
        }

        $compatibility = $this->calculateCompatibilityScore($listing, $data);

        return DB::transaction(static function () use ($listing, $applicantId, $data, $compatibility): RoomApplication {
            $application = RoomApplication::create([
                'room_listing_id' => $listing->id,
                'ad_id' => $listing->ad_id,
                'applicant_id' => $applicantId,
                'move_in_date' => $data['move_in_date'],
                'stay_months' => $data['stay_months'] ?? 1,
                'occupation' => $data['occupation'] ?? null,
                'monthly_income' => $data['monthly_income'] ?? null,
                'smoker' => (bool) ($data['smoker'] ?? false),
                'has_pets' => (bool) ($data['has_pets'] ?? false),
                'gender' => $data['gender'] ?? null,
                'message' => $data['message'] ?? null,
                'compatibility_score' => $compatibility,
                'status' => RoomApplicationStatus::Pending->value,
            ]);

            UserNotification::create([
                'user_id' => $listing->host_user_id,
                'type' => UserNotification::TYPE_ROOM_APPLICATION,
                'title' => 'طلب جديد لاستئجار غرفة',
                'body' => "وصلك طلب جديد بنسبة توافق {$compatibility}% على غرفتك.",
                'data' => [
                    'room_listing_id' => $listing->id,
                    'application_id' => $application->id,
                ],
            ]);

            return $application->fresh(['roomListing:id,ad_id,monthly_rent', 'applicant:id,name']);
        });
    }

    public function myApplications(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        $paginator = RoomApplication::query()
            ->where('applicant_id', $userId)
            ->with([
                'roomListing:id,ad_id,host_user_id,room_type,monthly_rent,deposit_amount',
                'roomListing.host:id,name,phone',
                'roomListing.host.vendorProfile:id,user_id,display_name,work_phone,whatsapp',
                'ad' => static fn ($q) => $q->withTrashed()->select(['id', 'title', 'share_slug']),
                'contract:id,contract_number,status',
                'contract.payments:id,contract_id,amount,due_date,status,transaction_id',
                'contract.payments.transaction:id,status,method',
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $paginator->getCollection()->each(static function (RoomApplication $app): void {
            $isApproved = in_array($app->status, [RoomApplicationStatus::Accepted, RoomApplicationStatus::Contracted], true);
            if (! $isApproved && $app->roomListing) {
                $listingClone = clone $app->roomListing;
                if ($listingClone->host) {
                    $hostClone = clone $listingClone->host;
                    $hostClone->makeHidden(['phone']);
                    if ($hostClone->vendorProfile) {
                        $vpClone = clone $hostClone->vendorProfile;
                        $vpClone->makeHidden(['work_phone', 'whatsapp']);
                        $hostClone->setRelation('vendorProfile', $vpClone);
                    }
                    $listingClone->setRelation('host', $hostClone);
                }
                $app->setRelation('roomListing', $listingClone);
            }
        });

        return $paginator;
    }

    public function hostApplications(int $hostUserId, ?int $roomListingId = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = RoomApplication::query()
            ->whereHas('roomListing', static fn ($q) => $q->where('host_user_id', $hostUserId))
            ->with([
                'roomListing:id,ad_id,room_type,monthly_rent',
                'ad' => static fn ($q) => $q->withTrashed()->select(['id', 'title', 'share_slug']),
                'applicant:id,name,avatar,phone',
                'applicant.creditProfile:id,user_id,score,tier,on_time_payments_count,late_payments_count',
                'contract:id,contract_number,status',
                'contract.payments:id,contract_id,amount,due_date,status,transaction_id',
                'contract.payments.transaction:id,status,method',
            ]);

        if ($roomListingId !== null) {
            $query->where('room_listing_id', $roomListingId);
        }

        $paginator = $query->orderByDesc('compatibility_score')->orderByDesc('id')->paginate($perPage);

        $paginator->getCollection()->each(static function (RoomApplication $app): void {
            $isApproved = in_array($app->status, [RoomApplicationStatus::Accepted, RoomApplicationStatus::Contracted], true);
            if (! $isApproved && $app->applicant) {
                $applicantClone = clone $app->applicant;
                $applicantClone->makeHidden(['phone']);
                $app->setRelation('applicant', $applicantClone);
            }
        });

        return $paginator;
    }

    public function acceptApplication(int $hostUserId, int $applicationId, ?string $hostNotes = null): array
    {
        return DB::transaction(function () use ($hostUserId, $applicationId, $hostNotes): array {
            $application = RoomApplication::query()->with('roomListing')->findOrFail($applicationId);
            $listing = $application->roomListing;

            if ((int) $listing->host_user_id !== $hostUserId) {
                throw new AccessDeniedHttpException('غير مصرح لك بإدارة هذا الطلب.');
            }

            if ($application->status !== RoomApplicationStatus::Pending) {
                throw new UnprocessableEntityHttpException('لا يمكن قبول هذا الطلب في حالته الحالية.');
            }

            if (! $this->featureFlags->isEnabled('electronic_contracts')) {
                $application->update([
                    'status' => RoomApplicationStatus::Accepted->value,
                    'host_notes' => $hostNotes,
                    'responded_at' => now(),
                ]);

                UserNotification::create([
                    'user_id' => $application->applicant_id,
                    'type' => UserNotification::TYPE_ROOM_APPLICATION,
                    'title' => 'تم قبول طلب استئجار الغرفة',
                    'body' => 'وافق المضيف على طلبك! يمكنك الآن التواصل معه مباشرة لتحديد موعد المعاينة.',
                    'data' => [
                        'room_listing_id' => $listing->id,
                        'application_id' => $application->id,
                    ],
                ]);

                return [
                    'application' => $application->fresh([
                        'roomListing:id,ad_id,host_user_id,room_type,monthly_rent',
                        'roomListing.host:id,name,phone',
                        'roomListing.host.vendorProfile:id,user_id,display_name,work_phone,whatsapp',
                    ]),
                    'contract' => null,
                ];
            }

            $creditProfile = $this->creditScoreService->getOrCreateProfile((int) $application->applicant_id);
            $monthlyRent = (float) $listing->monthly_rent;
            $depositAmount = (float) $listing->deposit_amount;

            $feePct = (float) $this->featureFlags->config('room_rental', 'platform_fee_pct', self::DEFAULT_PLATFORM_FEE_PCT);
            $baseFee = $feePct > 0 ? round($monthlyRent * ($feePct / 100), 2) : 0.0;
            $discountPct = (int) $creditProfile->fee_discount_pct;
            $platformFee = $baseFee > 0 ? round($baseFee * (1 - ($discountPct / 100)), 2) : 0.0;

            $startDate = Carbon::parse($application->move_in_date);
            $endDate = $startDate->copy()->addMonths(max(1, (int) $application->stay_months));

            $contract = RentalContract::create([
                'contract_type' => ContractType::RoomShare->value,
                'ad_id' => $listing->ad_id,
                'landlord_id' => $hostUserId,
                'tenant_id' => $application->applicant_id,
                'billing_cycle' => 'monthly',
                'rent_amount' => $monthlyRent,
                'deposit_amount' => $depositAmount,
                'platform_fee_amount' => $platformFee,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => ContractStatus::PendingSignatures->value,
                'landlord_signed_at' => now(),
                'terms_snapshot' => [
                    'room_listing_id' => $listing->id,
                    'room_type' => $listing->room_type instanceof \BackedEnum ? $listing->room_type->value : $listing->room_type,
                    'utilities_included' => (bool) $listing->utilities_included,
                    'house_rules' => $listing->house_rules,
                    'fee_discount_pct' => $discountPct,
                    'deposit_installments_eligible' => (bool) $creditProfile->deposit_installments_eligible,
                ],
            ]);

            $payments = [];

            if ($platformFee > 0) {
                $payments[] = ContractPayment::create([
                    'contract_id' => $contract->id,
                    'payer_id' => $application->applicant_id,
                    'payment_type' => ContractPaymentType::Fee->value,
                    'due_date' => now()->toDateString(),
                    'amount' => $platformFee,
                    'status' => ContractPaymentStatus::Scheduled->value,
                ]);
            }

            $payments[] = ContractPayment::create([
                'contract_id' => $contract->id,
                'payer_id' => $application->applicant_id,
                'payment_type' => ContractPaymentType::Rent->value,
                'due_date' => $startDate->toDateString(),
                'amount' => $monthlyRent,
                'status' => ContractPaymentStatus::Scheduled->value,
            ]);

            if ($depositAmount > 0) {
                if ($creditProfile->deposit_installments_eligible) {
                    $half = round($depositAmount / 2, 2);
                    $secondHalf = round($depositAmount - $half, 2);

                    $payments[] = ContractPayment::create([
                        'contract_id' => $contract->id,
                        'payer_id' => $application->applicant_id,
                        'payment_type' => ContractPaymentType::Deposit->value,
                        'due_date' => $startDate->toDateString(),
                        'amount' => $half,
                        'status' => ContractPaymentStatus::Scheduled->value,
                        'notes' => 'القسط الأول من التأمين (ميزة الفئة البلاتينية)',
                    ]);

                    $payments[] = ContractPayment::create([
                        'contract_id' => $contract->id,
                        'payer_id' => $application->applicant_id,
                        'payment_type' => ContractPaymentType::Deposit->value,
                        'due_date' => $startDate->copy()->addMonth()->toDateString(),
                        'amount' => $secondHalf,
                        'status' => ContractPaymentStatus::Scheduled->value,
                        'notes' => 'القسط الثاني من التأمين (ميزة الفئة البلاتينية)',
                    ]);
                } else {
                    $payments[] = ContractPayment::create([
                        'contract_id' => $contract->id,
                        'payer_id' => $application->applicant_id,
                        'payment_type' => ContractPaymentType::Deposit->value,
                        'due_date' => $startDate->toDateString(),
                        'amount' => $depositAmount,
                        'status' => ContractPaymentStatus::Scheduled->value,
                    ]);
                }
            }

            $application->update([
                'status' => RoomApplicationStatus::Contracted->value,
                'host_notes' => $hostNotes,
                'responded_at' => now(),
                'contract_id' => $contract->id,
            ]);

            UserNotification::create([
                'user_id' => $application->applicant_id,
                'type' => UserNotification::TYPE_CONTRACT_UPDATE,
                'title' => 'تم قبول طلبك وإصدار عقد الغرفة',
                'body' => "تم قبول طلبك وإصدار العقد رقم {$contract->contract_number}. يرجى مراجعة العقد وتوقيعه.",
                'data' => [
                    'contract_id' => $contract->id,
                    'application_id' => $application->id,
                ],
            ]);

            return [
                'application' => $application->fresh(),
                'contract' => $contract->fresh(['payments']),
            ];
        });
    }

    public function rejectApplication(int $hostUserId, int $applicationId, ?string $hostNotes = null): RoomApplication
    {
        $application = RoomApplication::query()->with('roomListing')->findOrFail($applicationId);

        if ((int) $application->roomListing->host_user_id !== $hostUserId) {
            throw new AccessDeniedHttpException('غير مصرح لك بإدارة هذا الطلب.');
        }

        if ($application->status !== RoomApplicationStatus::Pending) {
            throw new UnprocessableEntityHttpException('لا يمكن رفض هذا الطلب في حالته الحالية.');
        }

        $application->update([
            'status' => RoomApplicationStatus::Rejected->value,
            'host_notes' => $hostNotes,
            'responded_at' => now(),
        ]);

        UserNotification::create([
            'user_id' => $application->applicant_id,
            'type' => UserNotification::TYPE_ROOM_APPLICATION,
            'title' => 'تحديث على طلب الغرفة',
            'body' => 'تم الاعتذار عن طلب استئجار الغرفة من قبل المضيف.',
            'data' => ['application_id' => $application->id],
        ]);

        return $application->fresh();
    }

    /**
     * @param  array{reference?: ?string, proof_image?: mixed, notes?: ?string}  $options
     */
    public function initiatePaymentCheckout(int $userId, int $contractPaymentId, string $method, array $options = []): array
    {
        $payment = ContractPayment::query()->with('contract')->findOrFail($contractPaymentId);

        if ((int) $payment->payer_id !== $userId) {
            throw new AccessDeniedHttpException('غير مصرح لك بسداد هذه الدفعة.');
        }

        if ($payment->status === ContractPaymentStatus::Paid) {
            throw new UnprocessableEntityHttpException('تم سداد هذه الدفعة بالفعل.');
        }

        $isManual = in_array($method, ['vodafone_cash', 'instapay'], true);

        if ($isManual) {
            $hasPendingManual = Transaction::query()
                ->where('payable_type', ContractPayment::class)
                ->where('payable_id', $payment->id)
                ->where('status', 'pending')
                ->whereIn('method', ['vodafone_cash', 'instapay'])
                ->exists();

            if ($hasPendingManual) {
                throw new UnprocessableEntityHttpException('يوجد طلب سداد يدوي قيد المراجعة بالفعل لهذه الدفعة.');
            }
        }

        $user = User::query()->with('vendorProfile:id,user_id,display_name')->findOrFail($userId);

        $proofPath = ($options['proof_image'] ?? null) instanceof UploadedFile
            ? $options['proof_image']->store('payment_proofs', 'public')
            : null;
        $reference = isset($options['reference']) && trim((string) $options['reference']) !== ''
            ? trim((string) $options['reference'])
            : null;
        $userNotes = isset($options['notes']) && trim((string) $options['notes']) !== ''
            ? trim((string) $options['notes'])
            : null;

        $transaction = DB::transaction(function () use ($payment, $userId, $user, $method, $proofPath, $reference, $userNotes): Transaction {
            $transaction = Transaction::create([
                'vendor_profile_id' => $user->vendorProfile?->id,
                'user_id' => $userId,
                'ad_id' => $payment->contract?->ad_id,
                'payable_type' => ContractPayment::class,
                'payable_id' => $payment->id,
                'amount' => $payment->amount,
                'type' => 'room_contract_payment',
                'method' => $method,
                'status' => 'pending',
                'reference' => $reference,
                'proof_image' => $proofPath,
                'notes' => json_encode(array_filter([
                    'contract_payment_id' => $payment->id,
                    'contract_id' => $payment->contract_id,
                    'user_notes' => $userNotes,
                ])),
            ]);

            $payment->update(['transaction_id' => $transaction->id]);

            return $transaction;
        });

        try {
            NotificationService::notifyNewPayment(
                (string) ($user->name ?: 'مستأجر'),
                (float) $payment->amount,
                $method,
                (int) $transaction->id
            );
        } catch (\Throwable) {
            // Ignore admin bell notification failure
        }

        $checkout = $this->paymentService->initiatePolymorphicCheckout(
            $transaction,
            "دفعة عقد {$payment->contract?->contract_number}",
            $user
        );

        return [
            'payment' => $payment->fresh(),
            'transaction' => $transaction,
            'checkout' => $checkout,
        ];
    }

    /**
     * Manual transfer channel details for room contract payments.
     *
     * @return array{vodafone_cash: string, instapay: string, manual_payment_note: string}
     */
    public function getManualPaymentChannels(): array
    {
        return [
            'vodafone_cash' => (string) Setting::get('vodafone_number', config('services.payment.vodafone_number') ?: ''),
            'instapay' => (string) Setting::get('instapay_number', config('services.payment.instapay_number') ?: ''),
            'manual_payment_note' => (string) Setting::get('manual_payment_note', ''),
        ];
    }

    /**
     * Build default room section fields for the Filament Ad edit form.
     *
     * @return array<string, mixed>
     */
    public function getAdminRoomFormDefaults(Ad $ad): array
    {
        $room = RoomListing::query()
            ->where('ad_id', $ad->id)
            ->select([
                'id',
                'ad_id',
                'room_type',
                'bed_count',
                'gender_preference',
                'utilities_included',
                'is_active',
            ])
            ->first();

        return [
            'is_room_rental' => (bool) ($room && $room->is_active),
            'room_type' => $room?->room_type?->value ?? RoomType::PrivateRoom->value,
            'bed_count' => $room?->bed_count ?? 1,
            'gender_preference' => $room?->gender_preference?->value ?? GenderPreference::Any->value,
            'utilities_included' => $room ? (bool) $room->utilities_included : true,
        ];
    }

    /**
     * Extract and remove virtual room fields from a Filament Ad form payload.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function extractAdminRoomFormData(array &$data): array
    {
        $roomData = [
            'is_room_rental' => (bool) ($data['is_room_rental'] ?? false),
            'room_type' => $data['room_type'] ?? RoomType::PrivateRoom->value,
            'bed_count' => (int) ($data['bed_count'] ?? 1),
            'gender_preference' => $data['gender_preference'] ?? GenderPreference::Any->value,
            'utilities_included' => (bool) ($data['utilities_included'] ?? true),
        ];

        unset(
            $data['is_room_rental'],
            $data['room_type'],
            $data['bed_count'],
            $data['gender_preference'],
            $data['utilities_included']
        );

        if ($roomData['is_room_rental'] && empty($data['property_type'])) {
            $data['property_type'] = PropertyType::Room->value;
        }

        return $roomData;
    }

    /**
     * Create, update, or deactivate the ad's RoomListing from Filament Ad form data.
     *
     * @param  array<string, mixed>  $roomData
     */
    public function syncFromAdminForm(Ad $ad, array $roomData): void
    {
        if (! empty($roomData['is_room_rental'])) {
            $roomMonthlyRent = ! empty($roomData['room_monthly_rent']) && (float) $roomData['room_monthly_rent'] > 0
                ? (float) $roomData['room_monthly_rent']
                : (float) $ad->price;

            RoomListing::query()->updateOrCreate(
                ['ad_id' => $ad->id],
                [
                    'host_user_id' => $ad->user_id,
                    'room_type' => $roomData['room_type'] ?? RoomType::PrivateRoom->value,
                    'bed_count' => (int) ($roomData['bed_count'] ?? 1),
                    'gender_preference' => $roomData['gender_preference'] ?? GenderPreference::Any->value,
                    'utilities_included' => (bool) ($roomData['utilities_included'] ?? true),
                    'monthly_rent' => $roomMonthlyRent,
                    'is_active' => true,
                ]
            );

            CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');

            return;
        }

        $deactivated = RoomListing::query()
            ->where('ad_id', $ad->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        if ($deactivated > 0) {
            CacheVersion::bump('home', 'ads', 'marketplace', 'vendors', 'search', 'dashboard');
        }
    }
}
