<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SendWeeklyVendorDigestJob;
use App\Models\VendorProfile;
use Illuminate\Console\Command;

class SendWeeklyVendorDigestCommand extends Command
{
    protected $signature = 'vendors:send-weekly-digest';

    protected $description = 'Dispatch weekly performance and demand digest notifications to vendors';

    public function handle(): int
    {
        $dispatched = 0;

        VendorProfile::query()
            ->select(['id', 'user_id'])
            ->whereHas('ads', static fn ($q) => $q->whereNull('deleted_at'))
            ->chunkById(100, function ($vendors) use (&$dispatched): void {
                foreach ($vendors as $vendor) {
                    SendWeeklyVendorDigestJob::dispatch((int) $vendor->user_id);
                    $dispatched++;
                }
            });

        $this->info("Dispatched weekly digest jobs: {$dispatched}");

        return self::SUCCESS;
    }
}
