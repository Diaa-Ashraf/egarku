<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AdvertiserRole;
use App\Enums\VerificationLevel;
use App\Http\Resources\Public\VendorProfileResource;
use App\Interfaces\Services\VendorServiceInterface;
use App\Interfaces\VendorRepositoryInterface;
use App\Models\User;
use App\Support\CacheVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class VendorService implements VendorServiceInterface
{
    public function __construct(
        private VendorRepositoryInterface $vendorRepository
    ) {}

    // صفحة بروفايل المعلن / الشركة — كاش موحد عبر CacheVersion
    public function show(int $vendorId, array $filters = []): array
    {
        $vendor = CacheVersion::remember(
            'vendors',
            'profile',
            ['id' => $vendorId],
            900,
            function () use ($vendorId): array {
                $record = $this->vendorRepository->findById($vendorId);

                if (! $record) {
                    throw new ModelNotFoundException('المعلن غير موجود');
                }

                return (new VendorProfileResource($record))->resolve();
            }
        );

        $ads = CacheVersion::remember(
            'vendors',
            'ads',
            ['id' => $vendorId, 'filters' => $filters],
            600,
            function () use ($vendorId, $filters): array {
                $paginator = $this->vendorRepository->getAds($vendorId, $filters);

                return [
                    'data' => $paginator->items(),
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ];
            }
        );

        $reviews = CacheVersion::remember(
            'vendors',
            'reviews',
            ['id' => $vendorId],
            600,
            function () use ($vendorId): array {
                $paginator = $this->vendorRepository->getReviews($vendorId);

                return [
                    'data' => $paginator->items(),
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ];
            }
        );

        return [
            'vendor' => $vendor,
            'ads' => $ads,
            'reviews' => $reviews,
        ];
    }

    // تعديل بروفايل المعلن
    public function update(array $data, int $userId): array
    {
        $vendor = $this->vendorRepository->findByUserId($userId);

        if (! $vendor) {
            throw new ModelNotFoundException('ليس لديك ملف معلن');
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
            $user = User::select(['id', 'avatar'])->find($userId);
            if ($user?->avatar) {
                $oldPath = preg_replace('#^/?storage/#', '', ltrim($user->avatar, '/'));
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $avatarPath = $data['logo']->store('avatars', 'public');
            $user?->update(['avatar' => $avatarPath]);
        }

        $updated = $this->vendorRepository->update($vendor->id, $updateData);

        Cache::forget("vendor_profile_{$userId}");
        CacheVersion::bump('vendors', 'ads', 'home', 'marketplace');

        return (new VendorProfileResource($updated))->resolve();
    }
}
