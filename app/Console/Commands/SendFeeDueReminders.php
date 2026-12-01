<?php

namespace App\Console\Commands;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Notifications\FeeDueReminderPush;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendFeeDueReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cca:send-fee-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily Web Push reminders to parents of students with upcoming or overdue fee balances (deduplicated per day)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now('Asia/Manila')->toDateString();
        $upcomingThreshold = now('Asia/Manila')->addDays(7)->toDateString();

        // 1. Identify students with due/overdue installments or unpaid fee balances
        $installmentStudentIds = StudentInstallment::where('balance', '>', 0)
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $upcomingThreshold)
            ->pluck('student_id');

        $feeStudentIds = StudentFee::where('balance', '>', 0)
            ->where(function ($query) use ($upcomingThreshold) {
                $query->whereNull('due_date')
                      ->orWhereDate('due_date', '<=', $upcomingThreshold);
            })
            ->pluck('student_id');

        $studentIds = $installmentStudentIds->merge($feeStudentIds)->unique()->values();

        if ($studentIds->isEmpty()) {
            $this->info('No due or overdue student balances found for today.');
            return self::SUCCESS;
        }

        $activeSy = SchoolYear::where('is_current', true)->first();
        $studentsQuery = Student::with(['parents.user'])
            ->whereIn('id', $studentIds)
            ->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']);

        if ($activeSy) {
            $studentsQuery->where(function ($q) use ($activeSy) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']));
            });
        }

        $students = $studentsQuery->get();

        $dispatchedCount = 0;

        foreach ($students as $student) {
            $studentName = $student->full_name ?: 'your child';
            $actionUrl = route('parent.payments.index', ['student_id' => $student->id], false);

            foreach ($student->parents as $parentRecord) {
                $parentUser = $parentRecord->user;
                if (!$parentUser || !$parentUser->pushSubscriptions()->exists()) {
                    continue;
                }

                // Daily per-parent, per-student deduplication lock
                $dedupeKey = "cca_fee_push_sent:{$parentUser->id}:{$student->id}:{$today}";
                if (!Cache::add($dedupeKey, true, now('Asia/Manila')->endOfDay())) {
                    continue;
                }

                try {
                    $parentUser->notify(new FeeDueReminderPush($studentName, $actionUrl));
                    $dispatchedCount++;
                } catch (\Throwable $e) {
                    Log::warning("Scheduled fee reminder web push failed for user #{$parentUser->id}: " . $e->getMessage());
                }
            }
        }

        $this->info("Dispatched {$dispatchedCount} Web Push fee reminder(s) for {$today}.");
        return self::SUCCESS;
    }
}

