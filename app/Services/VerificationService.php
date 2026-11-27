<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\Ad;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationRequest;
use App\Support\CacheVersion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class VerificationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data, int $userId): VerificationRequest
    {
        $user = User::with('vendorProfile')->findOrFail($userId);
        $vendorProfile = $user->vendorProfile;

        $adId = isset($data['ad_id']) ? (int) $data['ad_id'] : null;

        if ($adId !== null) {
            $ownsAd = Ad::query()
                ->where('id', $adId)
                ->where('user_id', $userId)
                ->exists();

            if (! $ownsAd) {
                throw new \Exception('الإعلان غير موجود أو لا ينتمي لحسابك', 403);
            }
        }

        $duplicateExists = VerificationRequest::query()
            ->where('user_id', $userId)
            ->where('verification_type', $data['verification_type'])
            ->where('status', VerificationStatus::Pending->value)
            ->when(
                $adId !== null,
                static fn ($q) => $q->where('ad_id', $adId),
                static fn ($q) => $q->whereNull('ad_id')
            )
            ->exists();

        if ($duplicateExists) {
            throw new \Exception('لديك طلب توثيق قيد المراجعة بالفعل لهذا النوع', 422);
        }

        $storedDocs = [];
        foreach ($data['documents'] as $document) {
            if ($document instanceof UploadedFile) {
                $storedDocs[] = $document->store("verifications/{$userId}", 'public');
            } elseif (is_string($document) && $document !== '') {
                $storedDocs[] = $document;
            }
        }

        $verificationRequest = DB::transaction(static function () use ($userId, $vendorProfile, $adId, $data, $storedDocs): VerificationRequest {
            return VerificationRequest::create([
                'user_id' => $userId,
                'vendor_profile_id' => $vendorProfile?->id,
                'ad_id' => $adId,
                'verification_type' => $data['verification_type'],
                'documents' => $storedDocs,
                'notes' => $data['notes'] ?? null,
                'status' => VerificationStatus::Pending->value,
            ]);
        });

        try {
            NotificationService::notifyNewVerificationRequest(
                $vendorProfile?->display_name ?? $user->name,
                $vendorProfile?->id ?? $user->id
            );
        } catch (\Throwable) {
            // Do not fail user submission if admin bell notification is unavailable
        }

        return $verificationRequest->load([
            'ad:id,title',
            'vendorProfile:id,display_name,advertiser_role,is_direct_owner_verified,verification_level',
        ]);
    }

    public function listForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return VerificationRequest::query()
            ->where('user_id', $userId)
            ->select([
                'id',
                'user_id',
                'vendor_profile_id',
                'ad_id',
                'verification_type',
                'documents',
                'notes',
                'status',
                'rejection_reason',
                'reviewed_at',
                'expires_at',
                'created_at',
            ])
            ->with('ad:id,title')
            ->latest()
            ->paginate($perPage);
    }

    public function approve(VerificationRequest $verificationRequest, ?int $adminId = null): VerificationRequest
    {
        DB::transaction(static function () use ($verificationRequest, $adminId): void {
            $verificationRequest->update([
                'status' => VerificationStatus::Approved->value,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $verificationType = $verificationRequest->verification_type instanceof VerificationType
                ? $verificationRequest->verification_type
                : VerificationType::from((string) $verificationRequest->verification_type);

            $vendorProfile = $verificationRequest->vendorProfile ?? $verificationRequest->user?->vendorProfile;

            if ($vendorProfile) {
                $currentLevel = $vendorProfile->verification_level instanceof VerificationLevel
                    ? $vendorProfile->verification_level
                    : (VerificationLevel::tryFrom((string) $vendorProfile->verification_level) ?? VerificationLevel::None);

                $vendorUpdates = [
                    'is_verified' => true,
                    'verification_status' => 'approved',
                ];

                if ($verificationType === VerificationType::OwnershipProof) {
                    $vendorUpdates['verification_level'] = VerificationLevel::OwnerDirect->value;
                    $vendorUpdates['is_direct_owner_verified'] = true;
                    $vendorUpdates['owner_verified_at'] = now();
                    $vendorUpdates['advertiser_role'] = AdvertiserRole::Owner->value;
                } elseif ($verificationType === VerificationType::CommercialRegister) {
                    $vendorUpdates['verification_level'] = $currentLevel === VerificationLevel::OwnerDirect
                        ? VerificationLevel::OwnerDirect->value
                        : VerificationLevel::Business->value;
                } else {
                    $vendorUpdates['verification_level'] = $currentLevel === VerificationLevel::None
                        ? VerificationLevel::Identity->value
                        : $currentLevel->value;
                }

                $vendorProfile->update($vendorUpdates);
            }

            if ($verificationRequest->ad_id) {
                $adUpdates = [];
                if ($verificationType === VerificationType::OwnershipProof) {
                    $adUpdates['ownership_verified'] = true;
                    $adUpdates['is_verified_listing'] = true;
                    $adUpdates['verified_listing_at'] = now();
                } elseif ($verificationType === VerificationType::ListingProof) {
                    $adUpdates['is_verified_listing'] = true;
                    $adUpdates['verified_listing_at'] = now();
                }

                if ($adUpdates !== []) {
                    Ad::where('id', $verificationRequest->ad_id)->update($adUpdates);
                }
            }

            $body = match ($verificationType) {
                VerificationType::OwnershipProof => 'تمت الموافقة على إثبات الملكية وتفعيل شارة مالك وليس وسيط على حسابك.',
                VerificationType::ListingProof => 'تمت الموافقة على توثيق إعلانك وتفعيل شارة إعلان موثّق عليه.',
                default => 'تمت الموافقة على طلب التوثيق الخاص بك وتفعيل شارة الحساب الموثق.',
            };

            UserNotification::send([
                'user_id' => $verificationRequest->user_id,
                'type' => UserNotification::TYPE_VERIFICATION_UPDATE,
                'title' => 'تم قبول طلب التوثيق',
                'body' => $body,
                'related_id' => $verificationRequest->id,
                'related_type' => VerificationRequest::class,
            ]);
        });

        CacheVersion::bump('ads', 'search', 'home', 'marketplace');

        return $verificationRequest->fresh([
            'user:id,name',
            'vendorProfile',
            'ad:id,title,ownership_verified,is_verified_listing',
        ]);
    }

    public function reject(VerificationRequest $verificationRequest, string $reason, ?int $adminId = null): VerificationRequest
    {
        DB::transaction(static function () use ($verificationRequest, $reason, $adminId): void {
            $verificationRequest->update([
                'status' => VerificationStatus::Rejected->value,
                'rejection_reason' => $reason,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            UserNotification::send([
                'user_id' => $verificationRequest->user_id,
                'type' => UserNotification::TYPE_VERIFICATION_UPDATE,
                'title' => 'تم رفض طلب التوثيق',
                'body' => $reason,
                'related_id' => $verificationRequest->id,
                'related_type' => VerificationRequest::class,
            ]);
        });

        return $verificationRequest->fresh();
    }
}
