<?php

namespace App\Console\Commands;

use App\Models\StudentFee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncBillingStatuses extends Command
{
    protected $signature = 'billing:sync-statuses';

    protected $description = 'Synchronize fee balances and payment statuses';

    public function handle(): int
    {
        $updated = 0;

        StudentFee::query()
            ->select(['id', 'total_amount', 'amount_paid', 'balance', 'status'])
            ->chunkById(200, function ($fees) use (&$updated): void {
                foreach ($fees as $fee) {
                    $total = (float) $fee->total_amount;
                    $paid = max(0.0, min($total, (float) $fee->amount_paid));
                    $balance = max(0.0, round($total - $paid, 2));
                    $status = $balance <= 0
                        ? 'paid'
                        : ($paid > 0 ? 'partial' : 'unpaid');

                    if ((float) $fee->balance !== $balance || $fee->status !== $status || (float) $fee->amount_paid !== $paid) {
                        DB::table('student_fees')
                            ->where('id', $fee->id)
                            ->update([
                                'amount_paid' => $paid,
                                'balance' => $balance,
                                'status' => $status,
                                'updated_at' => now(),
                            ]);
                        $updated++;
                    }
                }
            });

        $this->info("Billing status synchronization complete: {$updated} records updated.");

        return self::SUCCESS;
    }
}
