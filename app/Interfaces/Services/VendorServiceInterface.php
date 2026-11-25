<?php

declare(strict_types=1);

namespace App\Interfaces\Services;

interface VendorServiceInterface
{
    public function show(int $vendorId, array $filters = []): array;

    /**
     * @return array<string, mixed>
     */
    public function update(array $data, int $userId): array;
}
