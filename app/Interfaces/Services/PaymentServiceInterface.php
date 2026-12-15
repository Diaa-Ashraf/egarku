<?php

namespace App\Interfaces\Services;

interface PaymentServiceInterface
{
    public function getPlans(?string $targetAudience = null): object;

    public function subscribe(array $data, int $userId): array;

    public function getServicePricing(): array;

    public function purchaseService(array $data, int $userId): array;

    public function paymobCallback(array $data): void;

    public function fawryCallback(array $data): void;

    public function confirmManual(int $transactionId): void;

    public function initiatePolymorphicCheckout(object $transaction, string $itemName, \App\Models\User $user): array;

    public function isPaymobConfigured(): bool;

    public function isFawryConfigured(): bool;

    public function ensureGatewayConfigured(string $method): void;
}
