<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\ReminderController;
use App\Models\ReminderDispatchLog;
use Illuminate\Console\Command;
use Illuminate\Http\Request;

class DispatchScheduledReminder extends Command
{
    protected $signature = 'reminders:dispatch {type : billing, grades, or enrollment}';

    protected $description = 'Dispatch a configured parent reminder on its scheduled cadence';

    public function handle(): int
    {
        $type = $this->argument('type');
        $periodStart = $type === 'grades' ? now()->startOfQuarter() : now()->startOfMonth();
        $logType = ucfirst($type) . ' Broadcast';

        $alreadySent = ReminderDispatchLog::where('type', $logType)
            ->whereIn('status', ['delivered', 'partial'])
            ->where('sent_at', '>=', $periodStart)
            ->exists();

        if ($alreadySent) {
            $this->info("{$type} reminder already dispatched for this period.");
            return self::SUCCESS;
        }

        app(ReminderController::class)->triggerDispatch(Request::create(
            '/admin/reminders/dispatch',
            'POST',
            ['type' => $type, 'channel' => 'both']
        ));

        $this->info("{$type} reminder dispatch completed.");
        return self::SUCCESS;
    }
}
