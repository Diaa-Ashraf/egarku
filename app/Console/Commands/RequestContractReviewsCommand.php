<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ContractStatus;
use App\Models\RentalContract;
use App\Models\Review;
use App\Models\UserNotification;
use App\Services\ContractReviewService;
use Illuminate\Console\Command;

class RequestContractReviewsCommand extends Command
{
    protected $signature = 'contracts:request-reviews';

    protected $description = 'نشر التقييمات المعلقة بعد مرور 14 يوماً وإرسال تذكير التقييم للعقود المكتملة';

    public function handle(ContractReviewService $contractReviewService): int
    {
        $publishedCount = 0;

        Review::query()
            ->whereNotNull('contract_id')
            ->whereNull('published_at')
            ->where('created_at', '<=', now()->subDays(14))
            ->chunkById(100, function ($reviews) use ($contractReviewService, &$publishedCount): void {
                foreach ($reviews as $review) {
                    $contractReviewService->publishReviewAndApplyImpact($review);
                    $publishedCount++;
                }
            });

        $remindedCount = 0;

        RentalContract::query()
            ->where('status', ContractStatus::Completed->value)
            ->where('updated_at', '>=', now()->subDays(7))
            ->with('reviews:id,contract_id,reviewer_id')
            ->chunkById(100, function ($contracts) use (&$remindedCount): void {
                foreach ($contracts as $contract) {
                    $reviewerIds = $contract->reviews->pluck('reviewer_id')->all();

                    foreach ([(int) $contract->tenant_id, (int) $contract->landlord_id] as $participantId) {
                        if ($participantId > 0 && ! in_array($participantId, $reviewerIds, true)) {
                            UserNotification::create([
                                'user_id' => $participantId,
                                'type' => UserNotification::TYPE_REVIEW_REQUEST,
                                'title' => 'تذكير بتقييم تجربة الإيجار',
                                'body' => "لا تنسَ تقييم تجربتك في العقد رقم {$contract->contract_number}.",
                                'data' => ['contract_id' => $contract->id],
                            ]);
                            $remindedCount++;
                        }
                    }
                }
            });

        $this->info("Published {$publishedCount} blind-window reviews and sent {$remindedCount} review reminders.");

        return self::SUCCESS;
    }
}
