<?php

declare(strict_types=1);

namespace App\Interfaces\Services;

use App\Models\Ad;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdServiceInterface
{
    public function show(int $id, ?int $userId, ?string $source = null): array;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getFeaturedAds(array $filters): LengthAwarePaginator;

    public function store(array $data, int $userId): array;

    public function update(int $id, array $data, int $userId): object;

    public function confirmAvailability(int $adId, int $userId): Ad;

    public function renew(int $adId, int $userId): Ad;

    public function destroy(int $id, int $userId): void;

    public function contact(int $adId, string $type, ?int $userId, string $ip, ?string $message = null, bool $wantsWhatsappReply = false, ?string $source = null): array;

    public function toggleSave(int $adId, int $userId): array;

    public function getSavedIds(int $userId): array;

    public function getSaved(int $userId): object;
}
