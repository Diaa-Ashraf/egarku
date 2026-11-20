<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\CorporateAccountStatus;
use App\Models\CorporateAccount;
use App\Models\CorporateInvoice;
use App\Services\B2bHousingService;
use Illuminate\Console\Command;

class GenerateB2bInvoicesCommand extends Command
{
    protected $signature = 'b2b:generate-invoices';

    protected $description = 'إصدار الفواتير الشهرية الموحدة لحسابات الشركات النشطة';

    public function handle(B2bHousingService $b2bHousingService): int
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = now()->endOfMonth();
        $generated = 0;

        CorporateAccount::query()
            ->where('status', CorporateAccountStatus::Active->value)
            ->whereHas('allocations', static fn ($q) => $q->where('status', 'active'))
            ->chunkById(50, function ($accounts) use ($b2bHousingService, $periodStart, $periodEnd, &$generated): void {
                foreach ($accounts as $account) {
                    $alreadyIssued = CorporateInvoice::query()
                        ->where('corporate_account_id', $account->id)
                        ->whereDate('billing_period_start', $periodStart->toDateString())
                        ->exists();

                    if ($alreadyIssued) {
                        continue;
                    }

                    try {
                        $b2bHousingService->generateConsolidatedInvoice($account->id, $periodStart, $periodEnd);
                        $generated++;
                    } catch (\Throwable) {
                        // Skip accounts without billable allocations in period
                    }
                }
            });

        $this->info("Generated {$generated} consolidated B2B invoices.");

        return self::SUCCESS;
    }
}
