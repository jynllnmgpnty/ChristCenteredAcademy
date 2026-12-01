<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\GeneralNotificationMail;
use App\Models\ReminderDispatchLog;
use App\Models\ReminderSetting;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Notifications\FeeDueReminderPush;
use App\Notifications\GeneralAnnouncementPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReminderController extends Controller
{
    private const SETTING_KEY = 'default';

    private const DEFAULT_SETTINGS = [
        'email_billing_monthly'    => true,
        'sys_billing_monthly'      => true,
        'email_grades_quarterly'   => true,
        'sys_grades_quarterly'     => true,
        'email_enrollment_status'  => true,
        'sys_enrollment_status'    => true,
        'email_alert_security'     => true,
    ];

    public function index()
    {
        // 1. Gather Authentic Metrics
        // A. Billing: Count parents with outstanding balance
        $billingOverdueCount = StudentFee::where('balance', '>', 0)->distinct('student_id')->count('student_id');
        $billingTotalOverdue = StudentFee::where('balance', '>', 0)->sum('balance');

        // B. Enrollment: Count students whose status is pending / unapproved
        $pendingEnrollmentCount = Student::where('enrollment_status', 'pending')->count();
        // C. Grades: Count ungraded subjects or general assignments
        $gradesPendingCount = 0;
        try {
            $gradesPendingCount = DB::table('subject_assignments')
                ->leftJoin('grades', 'subject_assignments.subject_id', '=', 'grades.subject_id')
                ->whereNull('grades.id')
                ->count();
        } catch (\Exception $e) {
            // Safe fallback
        }
        $settings = $this->getSettings();
        $dispatchLogs = ReminderDispatchLog::latest('sent_at')->limit(10)->get()->map(function ($log) {
            return [
                'recipient' => $log->recipient,
                'channel' => $log->channel,
                'type' => $log->type,
                'content' => $log->content,
                'timestamp' => optional($log->sent_at)->format('Y-m-d H:i:s') ?? $log->created_at->format('Y-m-d H:i:s'),
                'status' => $log->status,
            ];
        })->all();

        $activeSy = SchoolYear::where('is_current', true)->first();

        $studentsQuery = Student::select('id', 'first_name', 'last_name', 'student_number', 'grade_level')
            ->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']);

        if ($activeSy) {
            $studentsQuery->where(function ($q) use ($activeSy) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']));
            });
        }

        $students = $studentsQuery->orderBy('last_name')->get();

        return view('admin.reminders.index', compact(
            'billingOverdueCount',
            'billingTotalOverdue',
            'pendingEnrollmentCount',
            'gradesPendingCount',
            'settings',
            'dispatchLogs',
            'students'
        ));
    }

    public function saveSettings(Request $request)
    {
        $keys = [
            'email_billing_monthly',
            'sys_billing_monthly',
            'email_grades_quarterly',
            'sys_grades_quarterly',
            'email_enrollment_status',
            'sys_enrollment_status',
            'email_alert_security',
        ];

        $newSettings = [];
        foreach ($keys as $key) {
            $newSettings[$key] = $request->has($key);
        }

        ReminderSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['settings' => $newSettings]
        );

        // Log this action in security audit log
        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log('reminder_settings_update', 'Updated automated email and system notification configurations.');
        }

        return redirect()->route('admin.reminders.index')->with('success', 'Automated email and system notification settings saved successfully.');
    }

    public function triggerDispatch(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:billing,grades,enrollment',
            'channel' => 'required|in:email,system,both',
        ]);

        $type = $validated['type'];
        $channel = $validated['channel'];
        $settings = $this->getSettings();
        $channelKeys = $this->channelKeys($type);
        $emailEnabled = in_array($channel, ['email', 'both'], true) && !empty($settings[$channelKeys['email']]);
        $systemEnabled = in_array($channel, ['system', 'both'], true) && !empty($settings[$channelKeys['system']]);

        $systemDispatchedCount = 0;
        $emailDispatchedCount = 0;
        $emailFailedCount = 0;
        $failureReasons = [];

        // 1. Identify target parents based on reminder type
        $parents = collect();
        $notificationTitle = '';
        $notificationBody = '';
        $notificationCategory = 'system';
        $actionUrl = route('parent.dashboard');

        if ($type === 'billing') {
            $notificationTitle = 'Official Notice: Outstanding Tuition Balance';
            $notificationBody = 'Billing Reminder: Your child has an outstanding fee balance. Please check your e-CCA Tuition & Billing tab to settle the remaining balance or review the ledger breakdown.';
            $notificationCategory = 'billing';
            $actionUrl = route('parent.payments.index');

            $studentIds = StudentFee::where('balance', '>', 0)->pluck('student_id')->unique();
            $parents = ParentRecord::with('user')->whereHas('students', function($query) use ($studentIds) {
                $query->whereIn('students.id', $studentIds);
            })->get();
        } elseif ($type === 'grades') {
            $notificationTitle = 'Academic Advisory: Quarterly Report Cards Released';
            $notificationBody = 'Report Card Release: The quarterly subject grades have been finalized and encoded by faculty. The digital SF9 report card is now published inside your dashboard.';
            $notificationCategory = 'academic';
            $actionUrl = route('parent.grades.index', [], false);

            $parents = ParentRecord::with('user')->get();
        } else {
            $notificationTitle = 'Enrollment Requirements Checklist Advisory';
            $notificationBody = 'Enrollment Requirements Incomplete: Please upload outstanding enrollment credentials (e.g. Birth Certificate or SF9 Card) inside your student profile tab to finalize enrollment.';
            $notificationCategory = 'document';
            $actionUrl = route('parent.dashboard', [], false);

            $pendingStudentIds = Student::where('enrollment_status', 'pending')->pluck('id');
            $parents = ParentRecord::with('user')->whereHas('students', function($query) use ($pendingStudentIds) {
                $query->whereIn('students.id', $pendingStudentIds);
            })->get();
        }

        foreach ($parents as $parent) {
            // A. System Channel & Web Push
            if ($systemEnabled && $parent->user) {
                \App\Services\NotificationService::send(
                    $parent->user,
                    $notificationTitle,
                    $notificationBody,
                    category: $notificationCategory,
                    priority: 'normal',
                    actionUrl: $actionUrl,
                    senderName: 'CCA Administration',
                    icon: $notificationCategory === 'billing' ? 'credit-card' : ($notificationCategory === 'academic' ? 'graduation-cap' : 'file-text')
                );

                try {
                    if ($parent->user->pushSubscriptions()->exists()) {
                        if ($type === 'billing') {
                            $parent->user->notify(new FeeDueReminderPush('your child', $actionUrl));
                        } else {
                            $parent->user->notify(new GeneralAnnouncementPush($notificationTitle, $actionUrl));
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning("Reminder web push dispatch failed for user #{$parent->user->id}: " . $e->getMessage());
                }

                $systemDispatchedCount++;
            }

            // B. Email Channel (queued for hosting-friendly delivery)
            if ($emailEnabled) {
                $targetEmail = $parent->email ?: $parent->user?->email;
                if ($targetEmail) {
                    try {
                        Mail::to($targetEmail)->send(
                            new GeneralNotificationMail(
                                $notificationTitle,
                                $notificationTitle,
                                $notificationBody,
                                $parent->full_name ?: 'Parent / Guardian',
                                $actionUrl,
                                $type === 'billing' ? 'View Tuition & Billing in Portal' : ($type === 'grades' ? 'View Grades in Portal' : 'View in Parent Portal')
                            )
                        );
                        $emailDispatchedCount++;
                    } catch (\Throwable $e) {
                        $emailFailedCount++;
                        $failureReasons[] = $e->getMessage();
                        Log::warning("Reminder email dispatch error for {$targetEmail}: " . $e->getMessage());
                    }
                }
            }
        }

        // 2. Log entry for administrative dispatch history
        $logChannelText = $channel === 'both' ? 'Email & System' : ($channel === 'email' ? 'Email' : 'System Alert');
        $successfulDeliveries = $systemDispatchedCount + $emailDispatchedCount;
        $status = $successfulDeliveries === 0
            ? 'no_recipients'
            : ($emailFailedCount > 0 ? 'partial' : 'delivered');
        $newLog = [
            'recipient' => "{$successfulDeliveries} successful deliveries",
            'channel'   => $logChannelText,
            'type'      => ucfirst($type) . ' Broadcast',
            'content'   => '',
            'status'    => $status,
            'failure_reason' => $failureReasons ? implode('; ', array_unique($failureReasons)) : null,
            'sent_at'   => now(),
        ];

        if ($type === 'billing') {
            $newLog['content'] = "Dispatched outstanding balance statement alerts to parents.";
            $message = "Dispatched tuition reminders to parents successfully ({$logChannelText}).";
        } elseif ($type === 'grades') {
            $newLog['content'] = "Finalized report card grading compilation release alerts sent out.";
            $message = "Emailed & posted quarterly grades publication updates successfully ({$logChannelText}).";
        } else {
            $newLog['content'] = "Missing checklist requirement alerts sent out to pending applicants.";
            $message = "Sent out enrollment progress alerts successfully ({$logChannelText}).";
        }

        $newLog['content'] = $newLog['content'] ?: ($type === 'billing'
            ? 'Dispatched outstanding balance statement alerts to parents.'
            : ($type === 'grades'
                ? 'Finalized report card release alerts sent to parents.'
                : 'Missing enrollment requirement alerts sent to parents.'));
        ReminderDispatchLog::create($newLog);

        // Log this action in security audit log
        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log('reminder_bulk_dispatch', 'Triggered manual reminder broadcast for: ' . $type . ' via ' . $logChannelText);
        }

        $flashType = $status === 'delivered' ? 'success' : 'warning';
        return redirect()->route('admin.reminders.index')->with($flashType, $message . " {$successfulDeliveries} successful deliveries.");
    }

    /**
     * AJAX auto-refresh endpoint to search students with live parent & balance info.
     */
    public function searchStudents(Request $request)
    {
        $term = trim($request->get('q', ''));

        $activeSy = SchoolYear::where('is_current', true)->first();

        $query = Student::with(['user', 'parents.user', 'studentFees'])
            ->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']);

        if ($activeSy) {
            $query->where(function ($q) use ($activeSy) {
                $q->whereHas('enrollments', fn($eq) => $eq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']))
                  ->orWhere(fn($sq) => $sq->where('school_year_id', $activeSy->id)->whereNotIn('enrollment_status', ['dropped', 'transferred', 'archived']));
            });
        }

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'LIKE', "%{$term}%")
                  ->orWhere('last_name', 'LIKE', "%{$term}%")
                  ->orWhere('middle_name', 'LIKE', "%{$term}%")
                  ->orWhere('student_number', 'LIKE', "%{$term}%")
                  ->orWhere('lrn', 'LIKE', "%{$term}%")
                  ->orWhere('grade_level', 'LIKE', "%{$term}%")
                  ->orWhereHas('user', function ($uq) use ($term) {
                      $uq->where('name', 'LIKE', "%{$term}%")
                         ->orWhere('email', 'LIKE', "%{$term}%");
                  });
            });
        }

        $students = $query->orderBy('last_name')
            ->limit(15)
            ->get()
            ->map(function ($s) {
                $parentsInfo = $s->parents->map(function ($p) {
                    $email = $p->email ?: $p->user?->email;
                    return [
                        'name' => $p->full_name ?: 'Parent/Guardian',
                        'email' => $email,
                        'has_account' => !is_null($p->user_id),
                    ];
                })->values();

                $balance = (float) $s->studentFees->sum('balance');

                $gradeStr = $s->grade_level ?: 'Kindergarten / Unassigned';
                if ($s->grade_level && !str_starts_with(strtolower($s->grade_level), 'grade') && !str_starts_with(strtolower($s->grade_level), 'kinder')) {
                    $gradeStr = "Grade {$s->grade_level}";
                }

                return [
                    'id'             => $s->id,
                    'full_name'      => $s->full_name,
                    'first_name'     => $s->first_name,
                    'last_name'      => $s->last_name,
                    'student_number' => $s->student_number ?: 'No ID',
                    'lrn'            => $s->lrn ?: null,
                    'grade_level'    => $gradeStr,
                    'section'        => $s->section ?: 'Regular',
                    'initials'       => $s->initials,
                    'avatar_url'     => $s->avatar_url,
                    'balance'        => $balance,
                    'formatted_bal'  => number_format($balance, 2),
                    'parents'        => $parentsInfo,
                    'parent_summary' => $parentsInfo->isNotEmpty() 
                        ? $parentsInfo->pluck('name')->join(', ') 
                        : ($s->guardian_name ? "Guardian: {$s->guardian_name}" : 'No linked parent record'),
                    'has_parent'     => $parentsInfo->isNotEmpty() || !empty($s->guardian_name),
                ];
            });

        return response()->json([
            'success'  => true,
            'query'    => $term,
            'count'    => $students->count(),
            'students' => $students,
        ]);
    }

    /**
     * Dispatch targeted individual reminder for a specific student and their parent(s).
     */
    public function dispatchStudent(Request $request)
    {
        $validated = $request->validate([
            'student_id'     => 'required|exists:students,id',
            'reminder_type'  => 'required|in:billing,document,grades,custom',
            'channel'        => 'required|in:email,system,both',
            'custom_message' => 'nullable|string|max:1000',
        ]);

        $student = Student::with(['user', 'parents.user', 'fees'])->findOrFail($validated['student_id']);
        $type = $validated['reminder_type'];
        $channel = $validated['channel'];
        $customMsg = trim($validated['custom_message'] ?? '');

        $notificationTitle = '';
        $notificationBody = '';
        $notificationCategory = 'system';
        $actionUrl = '/';

        if ($type === 'billing') {
            $totalBalance = $student->fees->sum('balance');
            $notificationTitle = "Tuition & Fee Balance Notice: {$student->full_name}";
            $notificationBody = $customMsg ?: "Notice of Outstanding Balance: {$student->full_name} has an outstanding fee balance of ₱" . number_format($totalBalance, 2) . ". Kindly review your account breakdown in the Tuition & Billing tab.";
            $notificationCategory = 'billing';
            $actionUrl = route('parent.payments.index', ['student_id' => $student->id]);
        } elseif ($type === 'document') {
            $notificationTitle = "Document Submission Reminder: {$student->full_name}";
            $notificationBody = $customMsg ?: "Document Checklist Notice: Please submit or finalize the pending registration and enrollment documents for {$student->full_name} at the CCA Registrar's Office.";
            $notificationCategory = 'document';
            $actionUrl = route('parent.dashboard');
        } elseif ($type === 'grades') {
            $notificationTitle = "Academic & Report Card Notice: {$student->full_name}";
            $notificationBody = $customMsg ?: "Academic Grade Advisory: The latest quarterly grading records and report card updates for {$student->full_name} are available for viewing in the portal.";
            $notificationCategory = 'academic';
            $actionUrl = route('parent.grades.index');
        } else {
            $notificationTitle = "Official School Advisory for {$student->full_name}";
            $notificationBody = $customMsg ?: "Administrative Notice from Christ Centered Academy for student {$student->full_name}.";
            $notificationCategory = 'system';
            $actionUrl = route('parent.dashboard');
        }

        $systemCount = 0;
        $emailCount = 0;
        $emailFailed = 0;

        // 1. Deliver to Linked Parent(s)
        foreach ($student->parents as $parent) {
            if (in_array($channel, ['system', 'both'], true) && $parent->user) {
                \App\Services\NotificationService::send(
                    $parent->user,
                    $notificationTitle,
                    $notificationBody,
                    category: $notificationCategory,
                    priority: 'high',
                    actionUrl: $actionUrl,
                    senderName: 'CCA Administration',
                    icon: $notificationCategory === 'billing' ? 'credit-card' : ($notificationCategory === 'academic' ? 'award' : 'bell')
                );

                try {
                    if ($parent->user->pushSubscriptions()->exists()) {
                        if ($type === 'billing') {
                            $parent->user->notify(new FeeDueReminderPush($student->full_name ?: 'your child', $actionUrl));
                        } else {
                            $parent->user->notify(new GeneralAnnouncementPush($notificationTitle, $actionUrl));
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning("Direct student reminder web push failed for parent user #{$parent->user->id}: " . $e->getMessage());
                }

                $systemCount++;
            }

            if (in_array($channel, ['email', 'both'], true)) {
                $targetEmail = $parent->email ?: $parent->user?->email;
                if ($targetEmail) {
                    try {
                        Mail::to($targetEmail)->send(
                            new GeneralNotificationMail(
                                $notificationTitle,
                                $notificationTitle,
                                $notificationBody,
                                $parent->full_name ?: 'Parent / Guardian',
                                $actionUrl,
                                $type === 'billing' ? 'View Tuition & Billing in Portal' : ($type === 'grades' ? 'View Grades in Portal' : 'View in Parent Portal')
                            )
                        );
                        $emailCount++;
                    } catch (\Throwable $e) {
                        $emailFailed++;
                        Log::warning("Direct student reminder email failed for {$targetEmail}: " . $e->getMessage());
                    }
                }
            }
        }

        // 2. Deliver to Student Account if registered (Strictly exclude billing/financial collection notices)
        if ($student->user && $notificationCategory !== 'billing') {
            $studentActionUrl = match ($notificationCategory) {
                'academic' => route('student.grades.index', [], false),
                'document' => route('student.documents.index', [], false),
                default => route('student.dashboard', [], false),
            };

            if (in_array($channel, ['system', 'both'], true)) {
                \App\Services\NotificationService::send(
                    $student->user,
                    $notificationTitle,
                    $notificationBody,
                    category: $notificationCategory,
                    priority: 'normal',
                    actionUrl: $studentActionUrl,
                    senderName: 'CCA Administration',
                    icon: 'bell'
                );

                try {
                    if ($student->user->pushSubscriptions()->exists()) {
                        $student->user->notify(new GeneralAnnouncementPush($notificationTitle, $studentActionUrl));
                    }
                } catch (\Throwable $e) {
                    Log::warning("Direct student reminder web push failed for student user #{$student->user->id}: " . $e->getMessage());
                }

                $systemCount++;
            }

            if (in_array($channel, ['email', 'both'], true) && $student->user->email) {
                try {
                    Mail::to($student->user->email)->send(
                        new GeneralNotificationMail(
                            $notificationTitle,
                            $notificationTitle,
                            $notificationBody,
                            $student->full_name,
                            $studentActionUrl,
                            'View in Student Portal'
                        )
                    );
                    $emailCount++;
                } catch (\Throwable $e) {
                    $emailFailed++;
                    Log::warning("Direct student email failed for {$student->user->email}: " . $e->getMessage());
                }
            }
        }

        $logChannelText = $channel === 'both' ? 'Email & System' : ($channel === 'email' ? 'Email' : 'System Alert');
        $deliveries = $systemCount + $emailCount;

        ReminderDispatchLog::create([
            'recipient' => "{$student->full_name} ({$student->student_number})",
            'channel'   => $logChannelText,
            'type'      => 'Targeted Student (' . ucfirst($type) . ')',
            'content'   => \Illuminate\Support\Str::limit($notificationBody, 150),
            'status'    => $deliveries > 0 ? ($emailFailed > 0 ? 'partial' : 'delivered') : 'no_recipients',
            'sent_at'   => now(),
        ]);

        if (class_exists(\App\Services\AuditLogger::class)) {
            \App\Services\AuditLogger::log('reminder_direct_student', "Dispatched targeted {$type} reminder to student {$student->student_number} ({$student->full_name}) via {$logChannelText}");
        }

        return redirect()->route('admin.reminders.index')->with('success', "Targeted reminder sent for {$student->full_name} ({$deliveries} notifications dispatched via {$logChannelText}).");
    }

    private function getSettings(): array
    {
        $stored = ReminderSetting::firstOrCreate(
            ['key' => self::SETTING_KEY],
            ['settings' => self::DEFAULT_SETTINGS]
        );

        return array_merge(self::DEFAULT_SETTINGS, $stored->settings ?? []);
    }

    private function channelKeys(string $type): array
    {
        return match ($type) {
            'billing' => ['email' => 'email_billing_monthly', 'system' => 'sys_billing_monthly'],
            'grades' => ['email' => 'email_grades_quarterly', 'system' => 'sys_grades_quarterly'],
            'enrollment' => ['email' => 'email_enrollment_status', 'system' => 'sys_enrollment_status'],
        };
    }
}
