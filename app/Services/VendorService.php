<?php

namespace App\Services;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Interfaces\Services\VendorServiceInterface;
use App\Interfaces\VendorRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class VendorService implements VendorServiceInterface
{
    public function __construct(
        private VendorRepositoryInterface $vendorRepository
    ) {}

    // صفحة بروفايل المعلن / الشركة
    public function show(int $vendorId, array $filters = []): array
    {
        $vendor = $this->vendorRepository->findById($vendorId);

        if (! $vendor) {
            throw new \Exception('المعلن غير موجود', 404);
        }

        return [
            'vendor' => $vendor,
            'ads' => $this->vendorRepository->getAds($vendorId, $filters),
            'reviews' => $this->vendorRepository->getReviews($vendorId),
        ];
    }

    // تعديل بروفايل المعلن
    public function update(array $data, int $userId): object
    {
        $vendor = $this->vendorRepository->findByUserId($userId);

        if (! $vendor) {
            throw new \Exception('ليس لديك ملف معلن', 404);
        }

        $updateData = collect($data)->only([
            'display_name', 'company_name',
            'advertiser_role',
            'work_phone', 'whatsapp',
            'bio', 'website',
        ])->toArray();

        if (($updateData['advertiser_role'] ?? null) === AdvertiserRole::Broker->value) {
            $updateData['is_direct_owner_verified'] = false;
            $updateData['owner_verified_at'] = null;

            if ($vendor->verification_level === VerificationLevel::OwnerDirect) {
                $updateData['verification_level'] = $vendor->is_verified
                    ? VerificationLevel::Identity->value
                    : VerificationLevel::None->value;
            }
        }

        // رفع اللوجو / الأفاتار وتحديثه على حساب المستخدم
        if (! empty($data['logo'])) {
            $user = \App\Models\User::find($userId);
            if ($user?->avatar) {
                Storage::disk('public')->delete(str_replace('storage/', '', $user->avatar));
            }
            $avatarPath = $data['logo']->store('avatars', 'public');
            $user?->update(['avatar' => $avatarPath]);
        }

        $updated = $this->vendorRepository->update($vendor->id, $updateData);

        // clear cache
        Cache::forget("vendor_page_{$vendor->id}");
        Cache::forget("vendor_profile_{$userId}");

        return $updated;
    }
}
