<?php

namespace App\Interfaces;

interface DashboardRepositoryInterface
{
    public function getStats(int $userId, int $vendorId): array;

    public function getUsageStats(int $userId): object;

    public function getMyAds(int $userId): object;

    public function getSubscription(int $vendorId): ?object;

    public function getTransactions(int $vendorId): object;

    public function getInteractions(int $vendorId, int $userId): object;

    public function getCrmLeads(int $userId, array $filters = []): array;

    public function updateCrmLead(int $userId, int $leadId, array $data): ?object;

    public function replyCrmLead(int $userId, int $leadId, string $reply): ?object;

    public function getAnalytics(int $userId): array;

    public function getMyReviews(int $vendorId): object;

    public function getMostViewedAd(int $userId): ?object;

    public function getRecentActivities(int $vendorId): object;
}
